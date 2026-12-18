#!/usr/bin/env bash
set -euo pipefail

# Render seluruh diagram WPL Bogor menjadi SVG dan PNG 300 DPI dengan PlantUML.
# Kebutuhan:
#   - Python 3 + Pillow (menyimpan metadata 300 DPI pada PNG)
#   - Java 17+ dan PlantUML jar, atau perintah `plantuml` di PATH
#
# Pemakaian:
#   scripts/render-diagrams.sh
#   PLANTUML_JAR=/path/plantuml.jar scripts/render-diagrams.sh

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIAGRAM_DIR="$ROOT/docs/diagrams"
SUMBER="$DIAGRAM_DIR/sumber"
RENDER="$DIAGRAM_DIR/render"

PLANTUML_JAR="${PLANTUML_JAR:-/tmp/opencode/diagram-tools/plantuml.jar}"

if ! command -v python3 >/dev/null 2>&1; then
  echo "Python 3 tidak ditemukan." >&2
  exit 1
fi

if [[ -f "$PLANTUML_JAR" ]]; then
  PLANTUML=(java -DPLANTUML_LIMIT_SIZE=12000 -jar "$PLANTUML_JAR")
elif command -v plantuml >/dev/null 2>&1; then
  PLANTUML=(plantuml -DPLANTUML_LIMIT_SIZE=12000)
else
  echo "PlantUML tidak ditemukan di $PLANTUML_JAR dan perintah 'plantuml' tidak ada di PATH." >&2
  echo "Unduh dari https://github.com/plantuml/plantuml/releases lalu set PLANTUML_JAR." >&2
  exit 1
fi

mkdir -p "$RENDER"
rm -f "$RENDER"/*.svg "$RENDER"/*.png

echo "==> Render diagram PlantUML (SVG)"
"${PLANTUML[@]}" -tsvg -o "$RENDER" "$SUMBER"/*.puml

echo "==> Render diagram PlantUML (PNG 300 DPI)"
# PLANTUML_LIMIT_SIZE dinaikkan agar diagram tinggi tidak terpotong (bawaan 4096 px).
"${PLANTUML[@]}" -tpng -Sdpi=300 -o "$RENDER" "$SUMBER"/*.puml

echo "==> Menyimpan metadata 300 DPI pada PNG"
python3 - "$RENDER" <<'PY'
import sys
from pathlib import Path

from PIL import Image

for berkas in Path(sys.argv[1]).glob("*.png"):
    gambar = Image.open(berkas)
    gambar.save(berkas, dpi=(300, 300))
PY

echo "==> Selesai. Hasil ada di $RENDER"
