"""LRS (Logical Record Structure) basis data WPL Bogor.

Seluruh kolom tabel bisnis ditampilkan, termasuk PK/FK dan nullability.
Garis relasi menghubungkan baris atribut yang benar-benar berhubungan
(bukan sekadar sisi kotak tabel) dan dirutekan pada jalur ortogonal yang
tidak memotong teks tabel.

    python3 sumber/lrs.py
"""

from __future__ import annotations

from dataclasses import dataclass, field
from pathlib import Path

from _svgkit import Canvas, text_width

TABLE_W = 330
ROW_H = 21
HEADER_H = 27
OUT = Path(__file__).resolve().parent.parent / "render" / "lrs.svg"


@dataclass
class Table:
    name: str
    x: float
    y: float
    fields: list[tuple[str, str, str]] = field(default_factory=list)

    @property
    def height(self) -> float:
        return HEADER_H + len(self.fields) * ROW_H

    @property
    def bottom(self) -> float:
        return self.y + self.height

    def row_y(self, name: str) -> float:
        index = next(i for i, (field_name, _, _) in enumerate(self.fields) if field_name == name)
        return self.y + HEADER_H + index * ROW_H + ROW_H / 2

    @property
    def left(self) -> float:
        return self.x

    @property
    def right(self) -> float:
        return self.x + TABLE_W


def field(name: str, type_: str, marks: str = "") -> tuple[str, str, str]:
    return (name, type_, marks)


TABLES: dict[str, Table] = {
    "fasilitas": Table(
        "fasilitas",
        40,
        70,
        [
            field("id_fasilitas", "bigint", "PK"),
            field("kode_fasilitas", "char(5)", "unique"),
            field("nama", "varchar(100)"),
            field("slug", "varchar(120)", "unique"),
            field("deskripsi", "text", "nullable"),
            field("aktif", "boolean"),
            field("urutan", "smallint"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "tarif_fasilitas": Table(
        "tarif_fasilitas",
        470,
        70,
        [
            field("id_tarif_fasilitas", "bigint", "PK"),
            field("fasilitas_id", "bigint", "FK"),
            field("nama", "varchar(100)"),
            field("harga", "integer"),
            field("satuan", "varchar(20)"),
            field("aktif", "boolean"),
            field("urutan", "smallint"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "pemesanan_fasilitas": Table(
        "pemesanan_fasilitas",
        930,
        70,
        [
            field("id_pemesanan_fasilitas", "bigint", "PK"),
            field("pemesanan_id", "bigint", "FK"),
            field("fasilitas_id", "bigint", "FK, nullable"),
            field("nama_fasilitas", "varchar(100)"),
            field("tarif_fasilitas_id", "bigint", "FK, nullable"),
            field("nama_tarif", "varchar(100)", "nullable"),
            field("harga_satuan", "integer"),
            field("subtotal", "integer"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "pengaturan_sistem": Table(
        "pengaturan_sistem",
        1400,
        70,
        [
            field("id_pengaturan_sistem", "bigint", "PK"),
            field("kunci", "varchar(100)", "unique"),
            field("nilai", "text", "nullable"),
            field("keterangan", "varchar(150)", "nullable"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "kode_sequence": Table(
        "kode_sequence",
        1400,
        300,
        [
            field("prefix", "varchar(20)", "PK"),
            field("urutan", "integer"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "users": Table(
        "users",
        40,
        390,
        [
            field("id_user", "bigint", "PK"),
            field("kode_pengguna", "char(12)", "unique"),
            field("nama", "varchar(100)"),
            field("email", "varchar(150)", "unique"),
            field("password", "varchar(255)"),
            field("role", "enum"),
            field("nomor_telepon", "varchar(20)", "nullable"),
            field("aktif", "boolean"),
            field("token_ingat", "varchar(100)", "nullable"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
            field("deleted_at", "timestamp", "nullable"),
        ],
    ),
    "pemesanan": Table(
        "pemesanan",
        470,
        390,
        [
            field("id_pemesanan", "bigint", "PK"),
            field("kode_pemesanan", "char(11)", "unique"),
            field("pengguna_id", "bigint", "FK"),
            field("nama_kelompok", "varchar(150)"),
            field("jenis_kelompok", "varchar(100)"),
            field("tanggal_kunjungan", "date"),
            field("jumlah_anak", "smallint"),
            field("jumlah_dewasa", "smallint"),
            field("jumlah_peserta", "smallint"),
            field("jumlah_snack", "smallint"),
            field("harga_snack", "integer"),
            field("subtotal_snack", "integer"),
            field("catatan", "text", "nullable"),
            field("status", "varchar(40)"),
            field("status_pembayaran", "varchar(20)"),
            field("dikonfirmasi_oleh", "bigint", "FK, nullable"),
            field("total_harga", "integer"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "riwayat_pemesanan": Table(
        "riwayat_pemesanan",
        930,
        390,
        [
            field("id_riwayat_pemesanan", "bigint", "PK"),
            field("pemesanan_id", "bigint", "FK"),
            field("pengguna_id", "bigint", "FK, nullable"),
            field("status_lama", "varchar(40)", "nullable"),
            field("status_baru", "varchar(40)"),
            field("status_pembayaran_lama", "varchar(20)", "nullable"),
            field("status_pembayaran_baru", "varchar(20)", "nullable"),
            field("tanggal_lama", "date", "nullable"),
            field("tanggal_baru", "date", "nullable"),
            field("catatan", "text", "nullable"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "alternatif_jadwal": Table(
        "alternatif_jadwal",
        470,
        1010,
        [
            field("id_alternatif_jadwal", "bigint", "PK"),
            field("pemesanan_id", "bigint", "FK"),
            field("tanggal", "date"),
            field("status", "varchar(20)"),
            field("catatan", "text", "nullable"),
            field("dijawab_pada", "timestamp", "nullable"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
    "pembayaran": Table(
        "pembayaran",
        40,
        1230,
        [
            field("id_pembayaran", "bigint", "PK"),
            field("kode_pembayaran", "char(11)", "unique"),
            field("pemesanan_id", "bigint", "FK, unique"),
            field("jumlah", "integer"),
            field("metode", "varchar(30)"),
            field("dicatat_oleh", "bigint", "FK, nullable"),
            field("dibayar_pada", "timestamp"),
            field("catatan", "text", "nullable"),
            field("created_at", "timestamp", "nullable"),
            field("updated_at", "timestamp", "nullable"),
        ],
    ),
}

T = TABLES


@dataclass
class Edge:
    points: list[tuple[float, float]]
    parent_label: tuple[float, float, str] | None
    child_label: tuple[float, float, str]
    # "start" = teks dimulai di x, "end" = teks berakhir di x
    parent_anchor: str = "start"
    child_anchor: str = "end"


def edge(
    points: list[tuple[float, float]],
    parent: tuple[float, float, str] | None,
    child: tuple[float, float, str],
    parent_anchor: str = "start",
    child_anchor: str = "end",
) -> Edge:
    return Edge(points, parent, child, parent_anchor, child_anchor)


EDGES: list[Edge] = [
    # fasilitas (1) -> tarif_fasilitas (N)
    edge(
        [(T["fasilitas"].right, 104), (380, 104), (380, T["tarif_fasilitas"].row_y("fasilitas_id")),
         (T["tarif_fasilitas"].left, T["tarif_fasilitas"].row_y("fasilitas_id"))],
        (377, 120, "1"),
        (462, 122, "N"),
    ),
    # fasilitas (1) -> pemesanan_fasilitas (N), lewat koridor bawah blok atas
    edge(
        [(T["fasilitas"].right, 111), (386, 111), (386, 320), (850, 320),
         (850, T["pemesanan_fasilitas"].row_y("fasilitas_id")),
         (T["pemesanan_fasilitas"].left, T["pemesanan_fasilitas"].row_y("fasilitas_id"))],
        (390, 145, "1"),
        (914, 143, "N"),
    ),
    # tarif_fasilitas (1) -> pemesanan_fasilitas (N)
    edge(
        [(T["tarif_fasilitas"].right, T["tarif_fasilitas"].row_y("id_tarif_fasilitas")),
         (812, T["tarif_fasilitas"].row_y("id_tarif_fasilitas")),
         (812, T["pemesanan_fasilitas"].row_y("tarif_fasilitas_id")),
         (T["pemesanan_fasilitas"].left, T["pemesanan_fasilitas"].row_y("tarif_fasilitas_id"))],
        (806, 121, "1"),
        (914, 185, "N"),
    ),
    # users (1) -> pemesanan (N) : pengguna_id
    edge(
        [(T["users"].right, 427.5), (414, 427.5), (414, T["pemesanan"].row_y("pengguna_id")),
         (T["pemesanan"].left, T["pemesanan"].row_y("pengguna_id"))],
        (418, 455, "1"),
        (462, 462, "N"),
    ),
    # users (0..1) -> pemesanan (N) : dikonfirmasi_oleh
    edge(
        [(T["users"].right, 427.5), (392, 427.5), (392, T["pemesanan"].row_y("dikonfirmasi_oleh")),
         (T["pemesanan"].left, T["pemesanan"].row_y("dikonfirmasi_oleh"))],
        (396, 600, "0..1"),
        (462, 735, "N"),
    ),
    # users (0..1) -> riwayat_pemesanan (N) : pengguna_id
    edge(
        [(T["users"].right, 427.5), (440, 427.5), (440, 355), (844, 355),
         (844, T["riwayat_pemesanan"].row_y("pengguna_id")),
         (T["riwayat_pemesanan"].left, T["riwayat_pemesanan"].row_y("pengguna_id"))],
        (444, 368, "0..1"),
        (922, 483, "N"),
    ),
    # users (0..1) -> pembayaran (N) : dicatat_oleh
    edge(
        [(T["users"].left, 427.5), (12, 427.5), (12, T["pembayaran"].row_y("dicatat_oleh")),
         (T["pembayaran"].left, T["pembayaran"].row_y("dicatat_oleh"))],
        (36, 600, "0..1"),
        (34, 1365, "N"),
    ),
    # pemesanan (1) -> semua tabel anak di sisi kanan berbagi satu batang
    # keluar pada baris id; kardinalitas 1 ditulis sekali di batang tersebut.
    # pemesanan_fasilitas (N) : pemesanan_id
    edge(
        [(T["pemesanan"].right, 427.5), (870, 427.5),
         (870, T["pemesanan_fasilitas"].row_y("pemesanan_id")),
         (T["pemesanan_fasilitas"].left, T["pemesanan_fasilitas"].row_y("pemesanan_id"))],
        None,
        (922, 121, "N"),
    ),
    # riwayat_pemesanan (N) : pemesanan_id
    edge(
        [(T["pemesanan"].right, 427.5), (886, 427.5),
         (886, T["riwayat_pemesanan"].row_y("pemesanan_id")),
         (T["riwayat_pemesanan"].left, T["riwayat_pemesanan"].row_y("pemesanan_id"))],
        None,
        (922, 441, "N"),
    ),
    # alternatif_jadwal (N) : pemesanan_id
    edge(
        [(T["pemesanan"].right, 427.5), (812, 427.5),
         (812, T["alternatif_jadwal"].row_y("pemesanan_id")),
         (T["alternatif_jadwal"].right, T["alternatif_jadwal"].row_y("pemesanan_id"))],
        None,
        (808, 1061, "N"),
    ),
    # pembayaran (0..1) : pemesanan_id (unique)
    edge(
        [(T["pemesanan"].right, 427.5), (828, 427.5),
         (828, T["pembayaran"].row_y("pemesanan_id")),
         (T["pembayaran"].right, T["pembayaran"].row_y("pemesanan_id"))],
        (806, 415, "1"),
        (378, 1302, "0..1"),
    ),
]


def draw_table(canvas: Canvas, table: Table) -> None:
    canvas.rect(table.left, table.y, TABLE_W, table.height, stroke=1.3)
    canvas.line(
        [(table.left, table.y + HEADER_H), (table.right, table.y + HEADER_H)],
        width=1.1,
    )
    canvas.text(
        table.left + TABLE_W / 2,
        table.y + HEADER_H / 2 + 4,
        table.name,
        size=11,
        bold=True,
    )
    for name, type_, marks in table.fields:
        y = table.row_y(name)
        label = f"{name} : {type_}"
        if marks:
            label += f" ({marks})"
        x = table.left + 9
        if "PK" in marks:
            canvas.underlined_text(x, y + 3.5, label, size=9.5, anchor="start")
        else:
            canvas.text(x, y + 3.5, label, size=9.5, anchor="start")


def main() -> None:
    canvas = Canvas(1800, 1560)

    canvas.text(
        900,
        34,
        "LRS (Logical Record Structure) Basis Data WPL Bogor",
        size=15,
        bold=True,
    )

    for table in TABLES.values():
        draw_table(canvas, table)

    for item in EDGES:
        canvas.line(item.points, width=1.1, arrow=True)
        if item.parent_label is not None:
            px, py, ptext = item.parent_label
            canvas.text(px, py, ptext, size=9, anchor=item.parent_anchor, white_background=True)
        cx, cy, ctext = item.child_label
        canvas.text(cx, cy, ctext, size=9, anchor=item.child_anchor, white_background=True)

    canvas.text(
        40,
        1502,
        "Keterangan:",
        size=10,
        bold=True,
        anchor="start",
    )
    canvas.text(
        40,
        1522,
        "PK = primary key, FK = foreign key, unique = nilai unik, nullable = boleh kosong. "
        "Angka 1/N adalah kardinalitas relasi; arah panah menuju atribut foreign key.",
        size=10,
        anchor="start",
    )
    canvas.text(
        40,
        1542,
        "Tabel kode_sequence dan pengaturan_sistem tidak memiliki foreign key (berdiri sendiri).",
        size=10,
        anchor="start",
    )

    canvas.save(OUT)

    widest = max(
        text_width(f"{name} : {type_} ({marks})", 9.5)
        for table in TABLES.values()
        for name, type_, marks in table.fields
        if marks
    )
    print(f"LRS       -> {OUT}")
    print(f"lebar teks terpanjang: {widest:.1f}px (tersedia {TABLE_W - 18:.0f}px)")


if __name__ == "__main__":
    main()
