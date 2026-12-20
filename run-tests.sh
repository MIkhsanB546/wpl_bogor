#!/usr/bin/env bash
set -uo pipefail

# Menjalankan seluruh automated test WPL Bogor:
#   1. PHPUnit backend Laravel (SQLite in-memory dari phpunit.xml)
#   2. Flutter analyze + Flutter test aplikasi mobile
#   3. Bruno CLI untuk REST API terhadap database uji terpisah
#
# Hasil:
#   - Log terpisah per kelompok di testing-results/logs/
#   - Laporan Markdown di testing-results/TEST_REPORT.md
#
# Pemakaian:
#   ./run-tests.sh
#
# Variabel lingkungan opsional:
#   TEST_DB_NAME=wpl_bogor_testing TEST_DB_HOST=127.0.0.1 TEST_DB_PORT=3306
#   TEST_DB_USER=root TEST_DB_PASSWORD=
#   API_PORT=8010 BRUNO_VERSION=4.4.0 FLUTTER_BIN=flutter
#
# Catatan:
#   - Database uji dibuat/di-reset dengan `migrate:fresh --seed`; script menolak
#     berjalan jika TEST_DB_NAME sama dengan DB_DATABASE pada .env aplikasi.
#   - Server API dijalankan dengan `--no-reload` agar override env
#     (DB_DATABASE, CACHE_STORE) benar-benar diteruskan ke proses PHP server.
#   - CACHE_STORE=array dipakai pada server uji supaya throttle 5 req/menit
#     pada endpoint login/register tidak mengganggu urutan pengujian.

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
WEB="$ROOT/wpl_bogor_web"
MOBILE="$ROOT/wpl_bogor_mobile"
RESULTS="$ROOT/testing-results"
LOG_DIR="$RESULTS/logs"

TEST_DB_NAME="${TEST_DB_NAME:-wpl_bogor_testing}"
TEST_DB_HOST="${TEST_DB_HOST:-127.0.0.1}"
TEST_DB_PORT="${TEST_DB_PORT:-3306}"
TEST_DB_USER="${TEST_DB_USER:-root}"
TEST_DB_PASSWORD="${TEST_DB_PASSWORD:-}"
API_PORT="${API_PORT:-8010}"
API_BASE_URL="http://127.0.0.1:${API_PORT}/api/v1"
BRUNO_VERSION="${BRUNO_VERSION:-4.4.0}"
FLUTTER_BIN="${FLUTTER_BIN:-flutter}"

mkdir -p "$LOG_DIR"
rm -f "$LOG_DIR"/*.log "$LOG_DIR"/*.json \
      "$RESULTS/phpunit-junit.xml" "$RESULTS/bruno-report.json" \
      "$RESULTS/bruno-junit.xml" "$RESULTS/TEST_REPORT.md"

log() {
  echo "[$(date '+%H:%M:%S')] $*"
}

# --- Pengaman database uji --------------------------------------------------
if [[ ! "$TEST_DB_NAME" =~ ^[A-Za-z0-9_]+$ ]]; then
  echo "TEST_DB_NAME tidak valid: hanya huruf, angka, dan underscore yang diizinkan." >&2
  exit 2
fi

APP_DB_NAME="$(grep -E '^DB_DATABASE=' "$WEB/.env" 2>/dev/null | tail -n 1 | cut -d= -f2- | tr -d '\"'\'' ')"
if [[ "$TEST_DB_NAME" == "wpl_bogor" || ( -n "$APP_DB_NAME" && "$TEST_DB_NAME" == "$APP_DB_NAME" ) ]]; then
  echo "Menolak berjalan: TEST_DB_NAME ($TEST_DB_NAME) sama dengan database aplikasi ($APP_DB_NAME)." >&2
  echo "Gunakan database pengujian terpisah, misalnya wpl_bogor_testing." >&2
  exit 2
fi

SETUP_STATUS="FAIL"
PHPUNIT_STATUS="NOT RUN"
ANALYZE_STATUS="NOT RUN"
FLUTTER_STATUS="NOT RUN"
BRUNO_STATUS="NOT RUN"

SERVER_PID=""
cleanup_server() {
  if [[ -n "$SERVER_PID" ]] && kill -0 "$SERVER_PID" 2>/dev/null; then
    kill "$SERVER_PID" 2>/dev/null || true
    wait "$SERVER_PID" 2>/dev/null || true
  fi
  SERVER_PID=""
}
trap cleanup_server EXIT

# --- 1. Persiapkan database uji --------------------------------------------
log "Menyiapkan database uji '$TEST_DB_NAME'..."
{
  echo "==> Waktu: $(date '+%Y-%m-%d %H:%M:%S')"
  echo "==> Database uji: $TEST_DB_NAME ($TEST_DB_HOST:$TEST_DB_PORT, user $TEST_DB_USER)"
} > "$LOG_DIR/setup.log"

if ! command -v php >/dev/null 2>&1; then
  echo "Perintah 'php' tidak ditemukan." >> "$LOG_DIR/setup.log"
elif ! command -v mysql >/dev/null 2>&1; then
  echo "Perintah 'mysql' tidak ditemukan." >> "$LOG_DIR/setup.log"
else
  if MYSQL_PWD="$TEST_DB_PASSWORD" mysql -h"$TEST_DB_HOST" -P"$TEST_DB_PORT" -u"$TEST_DB_USER" \
      -e "CREATE DATABASE IF NOT EXISTS \`$TEST_DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" \
      >> "$LOG_DIR/setup.log" 2>&1; then
    log "Reset dan seed database uji (migrate:fresh --seed)..."
    if ( cd "$WEB" && env \
          DB_CONNECTION=mysql \
          DB_HOST="$TEST_DB_HOST" \
          DB_PORT="$TEST_DB_PORT" \
          DB_DATABASE="$TEST_DB_NAME" \
          DB_USERNAME="$TEST_DB_USER" \
          DB_PASSWORD="$TEST_DB_PASSWORD" \
          php artisan migrate:fresh --seed --force ) >> "$LOG_DIR/setup.log" 2>&1; then
      SETUP_STATUS="PASS"
    else
      echo "migrate:fresh --seed gagal." >> "$LOG_DIR/setup.log"
    fi
  else
    echo "Gagal membuat database uji." >> "$LOG_DIR/setup.log"
  fi
fi

if [[ "$SETUP_STATUS" == "PASS" ]]; then
  log "Database uji siap."
else
  log "PERINGATAN: persiapan database uji gagal (lihat $LOG_DIR/setup.log)."
fi

# --- 2. PHPUnit backend -----------------------------------------------------
log "Menjalankan PHPUnit..."
if [[ -x "$WEB/vendor/bin/phpunit" ]]; then
  (
    cd "$WEB" && \
    vendor/bin/phpunit --colors=never --log-junit "$RESULTS/phpunit-junit.xml"
  ) > "$LOG_DIR/phpunit.log" 2>&1
  if [[ $? -eq 0 ]]; then
    PHPUNIT_STATUS="PASS"
  else
    PHPUNIT_STATUS="FAIL"
  fi
else
  echo "vendor/bin/phpunit tidak ditemukan. Jalankan 'composer install' di wpl_bogor_web." > "$LOG_DIR/phpunit.log"
  PHPUNIT_STATUS="FAIL"
fi

# --- 3. Flutter analyze + test ---------------------------------------------
if command -v "$FLUTTER_BIN" >/dev/null 2>&1; then
  log "Menjalankan flutter analyze..."
  ( cd "$MOBILE" && "$FLUTTER_BIN" analyze ) > "$LOG_DIR/flutter-analyze.log" 2>&1
  if [[ $? -eq 0 ]]; then ANALYZE_STATUS="PASS"; else ANALYZE_STATUS="FAIL"; fi

  log "Menjalankan flutter test..."
  ( cd "$MOBILE" && "$FLUTTER_BIN" test --machine ) > "$LOG_DIR/flutter-test.log" 2>&1
  if [[ $? -eq 0 ]]; then FLUTTER_STATUS="PASS"; else FLUTTER_STATUS="FAIL"; fi
else
  echo "Perintah flutter ($FLUTTER_BIN) tidak ditemukan." > "$LOG_DIR/flutter-analyze.log"
  echo "Perintah flutter ($FLUTTER_BIN) tidak ditemukan." > "$LOG_DIR/flutter-test.log"
  ANALYZE_STATUS="NOT RUN"
  FLUTTER_STATUS="NOT RUN"
fi

# --- 4. Bruno CLI terhadap server API + database uji ------------------------
BRUNO_CMD=()
if command -v bru >/dev/null 2>&1; then
  BRUNO_CMD=(bru)
elif command -v npx >/dev/null 2>&1; then
  BRUNO_CMD=(npx -y "@usebruno/cli@${BRUNO_VERSION}")
fi

if [[ "$SETUP_STATUS" != "PASS" ]]; then
  echo "Database uji tidak siap; pengujian Bruno tidak dijalankan." > "$LOG_DIR/bruno.log"
  BRUNO_STATUS="NOT RUN"
elif [[ ${#BRUNO_CMD[@]} -eq 0 ]]; then
  echo "Bruno CLI tidak ditemukan (butuh perintah 'bru' atau 'npx')." > "$LOG_DIR/bruno.log"
  BRUNO_STATUS="NOT RUN"
elif ! command -v curl >/dev/null 2>&1; then
  echo "Perintah 'curl' tidak ditemukan untuk memeriksa kesiapan server API." > "$LOG_DIR/bruno.log"
  BRUNO_STATUS="NOT RUN"
else
  log "Menjalankan server API uji di $API_BASE_URL ..."
  (
    cd "$WEB" && exec env \
      DB_CONNECTION=mysql \
      DB_HOST="$TEST_DB_HOST" \
      DB_PORT="$TEST_DB_PORT" \
      DB_DATABASE="$TEST_DB_NAME" \
      DB_USERNAME="$TEST_DB_USER" \
      DB_PASSWORD="$TEST_DB_PASSWORD" \
      CACHE_STORE=array \
      SESSION_DRIVER=array \
      php artisan serve --no-reload --host=127.0.0.1 --port="$API_PORT"
  ) > "$LOG_DIR/bruno-server.log" 2>&1 &
  SERVER_PID=$!

  READY=0
  for _ in $(seq 1 40); do
    if ! kill -0 "$SERVER_PID" 2>/dev/null; then
      break
    fi
    CODE="$(curl -s -o /dev/null -w '%{http_code}' "$API_BASE_URL/fasilitas" 2>/dev/null || true)"
    if [[ "$CODE" == "200" ]]; then
      READY=1
      break
    fi
    sleep 0.5
  done

  if [[ "$READY" -eq 1 ]]; then
    log "Menjalankan Bruno collection (urutan folder: Auth -> Fasilitas -> Pengaturan -> Profil -> Pemesanan -> Alternatif -> Sesi)..."
    (
      cd "$WEB/docs/api/bruno" && \
      "${BRUNO_CMD[@]}" run \
        --env Local \
        --env-var "baseUrl=$API_BASE_URL" \
        --reporter-json "$RESULTS/bruno-report.json" \
        --reporter-junit "$RESULTS/bruno-junit.xml"
    ) > "$LOG_DIR/bruno.log" 2>&1
    if [[ $? -eq 0 ]]; then
      BRUNO_STATUS="PASS"
    else
      BRUNO_STATUS="FAIL"
    fi
  else
    {
      echo "Server API uji tidak siap di $API_BASE_URL."
      echo "Lihat $LOG_DIR/bruno-server.log untuk detail."
    } > "$LOG_DIR/bruno.log"
    BRUNO_STATUS="NOT RUN"
  fi

  cleanup_server
fi

# --- 5. Buat laporan Markdown ----------------------------------------------
log "Menyusun laporan Markdown..."
python3 - "$RESULTS" "$LOG_DIR" "$TEST_DB_NAME" "$API_BASE_URL" \
  "$SETUP_STATUS" "$PHPUNIT_STATUS" "$ANALYZE_STATUS" "$FLUTTER_STATUS" "$BRUNO_STATUS" <<'PY'
import datetime
import json
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

results_dir = Path(sys.argv[1])
log_dir = Path(sys.argv[2])
test_db = sys.argv[3]
api_base_url = sys.argv[4]
status = {
    "setup": sys.argv[5],
    "phpunit": sys.argv[6],
    "analyze": sys.argv[7],
    "flutter": sys.argv[8],
    "bruno": sys.argv[9],
}


def parse_phpunit(path: Path):
    if not path.exists():
        return None
    try:
        root = ET.parse(path).getroot()
    except ET.ParseError:
        return None

    cases = list(root.iter("testcase"))
    failed = []
    skipped = 0
    passed = 0
    for case in cases:
        name = "{}::{}".format(case.get("classname", ""), case.get("name", ""))
        if case.find("failure") is not None or case.find("error") is not None:
            failed.append(name)
        elif case.find("skipped") is not None:
            skipped += 1
        else:
            passed += 1

    return {
        "total": len(cases),
        "pass": passed,
        "fail": len(failed),
        "not_run": skipped,
        "failed": failed,
    }


def parse_bruno(path: Path):
    if not path.exists():
        return None
    try:
        data = json.loads(path.read_text(encoding="utf-8"))
    except (json.JSONDecodeError, OSError):
        return None

    requests = []
    tests = []
    for iteration in data:
        for result in iteration.get("results", []) or []:
            filename = (result.get("test") or {}).get("filename", "")
            response = result.get("response") or {}
            requests.append({
                "filename": filename,
                "name": result.get("name") or filename,
                "status": result.get("status", "unknown"),
                "http": response.get("status"),
            })
            for test_result in result.get("testResults", []) or []:
                tests.append({
                    "request": filename,
                    "description": test_result.get("description", ""),
                    "status": test_result.get("status", "unknown"),
                })

    failed = [t for t in tests if t["status"] != "pass"]
    return {
        "total": len(tests),
        "pass": sum(1 for t in tests if t["status"] == "pass"),
        "fail": len(failed),
        "not_run": sum(1 for t in tests if t["status"] == "skipped"),
        "failed": failed,
        "requests_total": len(requests),
        "requests_pass": sum(1 for r in requests if r["status"] == "pass"),
        "requests_fail": sum(1 for r in requests if r["status"] != "pass"),
        "requests": requests,
    }


def parse_flutter(path: Path):
    if not path.exists():
        return None

    names = {}
    done = []
    try:
        lines = path.read_text(encoding="utf-8", errors="replace").splitlines()
    except OSError:
        return None

    for line in lines:
        line = line.strip()
        if not line.startswith("{"):
            continue
        try:
            event = json.loads(line)
        except json.JSONDecodeError:
            continue

        event_type = event.get("type")
        if event_type == "testStart":
            test = event.get("test") or {}
            names[test.get("id")] = test.get("name", "")
        elif event_type == "testDone":
            if event.get("hidden"):
                continue
            done.append({
                "name": names.get(event.get("testID"), str(event.get("testID"))),
                "result": event.get("result"),
                "skipped": bool(event.get("skipped")),
            })

    failed = [
        item["name"]
        for item in done
        if item["result"] != "success" and not item["skipped"]
    ]
    return {
        "total": len(done),
        "pass": sum(1 for d in done if d["result"] == "success" and not d["skipped"]),
        "fail": len(failed),
        "not_run": sum(1 for d in done if d["skipped"]),
        "failed": failed,
    }


phpunit = parse_phpunit(results_dir / "phpunit-junit.xml")
bruno = parse_bruno(results_dir / "bruno-report.json")
flutter = parse_flutter(log_dir / "flutter-test.log")


def fmt(value):
    return "-" if value is None else str(value)


def group_row(label, group_status, metrics):
    if group_status in ("PASS", "FAIL") and metrics is not None:
        return "| {} | {} | {} | {} | {} | {} |".format(
            label,
            metrics["total"],
            metrics["pass"],
            metrics["fail"],
            metrics["not_run"],
            group_status,
        )
    return "| {} | - | - | - | - | {} |".format(label, group_status)


def folder_breakdown(bruno_data):
    if not bruno_data:
        return []
    grouped = {}
    for request in bruno_data["requests"]:
        folder = request["filename"].split("/")[0] if "/" in request["filename"] else "(root)"
        entry = grouped.setdefault(folder, {"total": 0, "pass": 0, "fail": 0})
        entry["total"] += 1
        if request["status"] == "pass":
            entry["pass"] += 1
        else:
            entry["fail"] += 1
    return sorted(grouped.items())


lines = []
lines.append("# Laporan Automated Testing WPL Bogor")
lines.append("")
lines.append("- Waktu pengujian: {}".format(datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S")))
lines.append("- Database uji: `{}` (di-reset dengan `migrate:fresh --seed`; database aplikasi tidak disentuh)".format(test_db))
lines.append("- Base URL API uji: `{}`".format(api_base_url))
lines.append("- Runner: `run-tests.sh`")
lines.append("")

lines.append("## Ringkasan")
lines.append("")
lines.append("| Kelompok | Total Test | PASS | FAIL | BELUM DIJALANKAN | Status |")
lines.append("|---|---:|---:|---:|---:|---|")
lines.append(group_row("PHPUnit (Backend Laravel)", status["phpunit"], phpunit))
lines.append(group_row("Bruno (REST API)", status["bruno"], bruno))
lines.append(group_row("Flutter Test (Mobile)", status["flutter"], flutter))
lines.append("| Flutter Analyze (pemeriksaan statis) | - | - | - | - | {} |".format(status["analyze"]))
lines.append("")

executed_groups = []
for metrics, group_status in ((phpunit, status["phpunit"]), (bruno, status["bruno"]), (flutter, status["flutter"])):
    if group_status in ("PASS", "FAIL") and metrics is not None:
        executed_groups.append(metrics)

total = sum(m["total"] for m in executed_groups) if executed_groups else 0
total_pass = sum(m["pass"] for m in executed_groups) if executed_groups else 0
total_fail = sum(m["fail"] for m in executed_groups) if executed_groups else 0
total_not_run = sum(m["not_run"] for m in executed_groups) if executed_groups else 0
evaluated = total_pass + total_fail
percentage = (total_pass / evaluated * 100) if evaluated else 0.0

lines.append("- Total test terdeteksi: **{}** (PASS: **{}**, FAIL: **{}**, belum dijalankan/skipped: **{}**)".format(
    total, total_pass, total_fail, total_not_run
))
lines.append("- Persentase keberhasilan (PASS / (PASS + FAIL)): **{:.1f}%**".format(percentage))
lines.append("")

lines.append("## Detail")
lines.append("")
lines.append("### PHPUnit (Backend Laravel)")
lines.append("")
if phpunit is None:
    lines.append("- Hasil tidak tersedia. Status: **{}**.".format(status["phpunit"]))
    lines.append("- Log: `testing-results/logs/phpunit.log`")
else:
    lines.append("- Total: {}, PASS: {}, FAIL: {}, skipped: {}.".format(
        phpunit["total"], phpunit["pass"], phpunit["fail"], phpunit["not_run"]
    ))
    if phpunit["failed"]:
        lines.append("- Test gagal:")
        for name in phpunit["failed"]:
            lines.append("  - `{}`".format(name))
    else:
        lines.append("- Semua test yang dieksekusi lulus.")
    lines.append("- Log: `testing-results/logs/phpunit.log`; JUnit: `testing-results/phpunit-junit.xml`")
lines.append("")

lines.append("### Bruno (REST API)")
lines.append("")
if bruno is None:
    lines.append("- Hasil tidak tersedia. Status: **{}**.".format(status["bruno"]))
    lines.append("- Log: `testing-results/logs/bruno.log`")
else:
    lines.append("- Request: {} (PASS: {}, FAIL: {}); Test/assertion block: {} (PASS: {}, FAIL: {}).".format(
        bruno["requests_total"], bruno["requests_pass"], bruno["requests_fail"],
        bruno["total"], bruno["pass"], bruno["fail"]
    ))
    breakdown = folder_breakdown(bruno)
    if breakdown:
        lines.append("")
        lines.append("| Folder | Request | Request PASS | Request FAIL |")
        lines.append("|---|---:|---:|---:|")
        for folder, counts in breakdown:
            lines.append("| {} | {} | {} | {} |".format(folder, counts["total"], counts["pass"], counts["fail"]))
        lines.append("")
    if bruno["failed"]:
        lines.append("- Test gagal:")
        for item in bruno["failed"]:
            lines.append("  - `{}` — {} (`{}`)".format(item["request"], item["description"], item["status"]))
    else:
        lines.append("- Semua request dan assertion lulus.")
    lines.append("- Log: `testing-results/logs/bruno.log`; JSON: `testing-results/bruno-report.json`; JUnit: `testing-results/bruno-junit.xml`")
lines.append("")

lines.append("### Flutter (Mobile)")
lines.append("")
lines.append("- `flutter analyze`: **{}** (log: `testing-results/logs/flutter-analyze.log`)".format(status["analyze"]))
if flutter is None:
    lines.append("- `flutter test`: hasil tidak tersedia. Status: **{}**.".format(status["flutter"]))
    lines.append("- Log: `testing-results/logs/flutter-test.log`")
else:
    lines.append("- `flutter test`: Total: {}, PASS: {}, FAIL: {}, skipped: {}.".format(
        flutter["total"], flutter["pass"], flutter["fail"], flutter["not_run"]
    ))
    if flutter["failed"]:
        lines.append("- Test gagal:")
        for name in flutter["failed"]:
            lines.append("  - `{}`".format(name))
    else:
        lines.append("- Semua test yang dieksekusi lulus.")
    lines.append("- Log (JSON events): `testing-results/logs/flutter-test.log`")
lines.append("")

lines.append("## Test Belum Dijalankan")
lines.append("")
if total_not_run == 0 and all(
    status[key] in ("PASS", "FAIL") for key in ("phpunit", "bruno", "flutter")
):
    lines.append("- Tidak ada test yang di-skipped pada eksekusi ini.")
else:
    lines.append("- Skipped pada kelompok yang berjalan: {}".format(total_not_run))
    for label, key in (("PHPUnit", "phpunit"), ("Bruno", "bruno"), ("Flutter Test", "flutter")):
        if status[key] == "NOT RUN":
            lines.append("- Kelompok **{}** tidak dijalankan (lihat log terkait).".format(label))
if status["setup"] != "PASS":
    lines.append("- Persiapan database uji **gagal**; pengujian Bruno tidak dijalankan.")
if status["analyze"] == "NOT RUN":
    lines.append("- `flutter analyze` tidak dijalankan (Flutter tidak tersedia).")
if status["flutter"] == "NOT RUN":
    lines.append("- `flutter test` tidak dijalankan (Flutter tidak tersedia).")
lines.append("- Di luar cakupan automated suite ini: pengujian UI web manual di browser (portal pengunjung dan dashboard admin) tidak memakai browser automation.")
lines.append("")

lines.append("## Catatan Lingkungan")
lines.append("")
lines.append("- PHPUnit memakai SQLite in-memory sesuai `wpl_bogor_web/phpunit.xml`.")
lines.append("- Bruno berjalan berurutan sesuai folder: Auth, Fasilitas, Pengaturan, Profil, Pemesanan, Alternatif, Sesi. Token dan ID dibuat dinamis lewat script post-response.")
lines.append("- Server API uji memakai database `{}` dan `CACHE_STORE=array` agar throttle login/register tidak mengganggu urutan request.".format(test_db))
lines.append("- Tidak ada perubahan business logic aplikasi pada pembuatan suite ini.")
lines.append("")
lines.append("## Log & Artefak")
lines.append("")
lines.append("- `testing-results/logs/setup.log` — persiapan database uji")
lines.append("- `testing-results/logs/phpunit.log` — output PHPUnit")
lines.append("- `testing-results/logs/flutter-analyze.log` — output flutter analyze")
lines.append("- `testing-results/logs/flutter-test.log` — output flutter test (JSON events)")
lines.append("- `testing-results/logs/bruno.log` — output Bruno CLI")
lines.append("- `testing-results/logs/bruno-server.log` — log server API uji")
lines.append("- `testing-results/phpunit-junit.xml`, `testing-results/bruno-report.json`, `testing-results/bruno-junit.xml` — hasil terstruktur")
lines.append("")

report_path = results_dir / "TEST_REPORT.md"
report_path.write_text("\n".join(lines) + "\n", encoding="utf-8")
print("Laporan ditulis ke {}".format(report_path))
PY
REPORT_STATUS=$?

# --- 6. Exit code -----------------------------------------------------------
if [[ "$REPORT_STATUS" -ne 0 ]]; then
  log "Gagal menyusun laporan Markdown."
  exit 1
fi

if [[ "$SETUP_STATUS" == "PASS" && "$PHPUNIT_STATUS" == "PASS" && \
      "$ANALYZE_STATUS" == "PASS" && "$FLUTTER_STATUS" == "PASS" && \
      "$BRUNO_STATUS" == "PASS" ]]; then
  log "Selesai: semua kelompok test lulus. Laporan: $RESULTS/TEST_REPORT.md"
  exit 0
fi

log "Selesai: ada kelompok test yang gagal atau belum dijalankan. Laporan: $RESULTS/TEST_REPORT.md"
exit 1
