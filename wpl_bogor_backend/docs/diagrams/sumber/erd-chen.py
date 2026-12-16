"""ERD notasi Chen untuk basis data WPL Bogor.

Sumber diagram berupa data terstruktur di bawah, sehingga posisi entitas,
atribut, relasi, dan kardinalitas dapat disunting lalu dirender ulang.
Jalankan dari direktori ``docs/diagrams``:

    python3 sumber/erd-chen.py

Hasil: ``render/erd-chen.svg`` (PNG dibuat oleh scripts/render-diagrams.sh).
"""

from __future__ import annotations

from dataclasses import dataclass, field
from pathlib import Path

from _svgkit import Canvas, text_width

ENTITY_W = 200
ENTITY_H = 54
ATTR_RY = 16
ATTR_GAP = 16
OUT = Path(__file__).resolve().parent.parent / "render" / "erd-chen.svg"


@dataclass
class Entity:
    name: str
    x: float
    y: float
    attributes: list[tuple[str, bool]] = field(default_factory=list)  # (teks, primary)
    fan_below: bool = False

    @property
    def top(self) -> float:
        return self.y - ENTITY_H / 2

    @property
    def bottom(self) -> float:
        return self.y + ENTITY_H / 2

    @property
    def left(self) -> float:
        return self.x - ENTITY_W / 2

    @property
    def right(self) -> float:
        return self.x + ENTITY_W / 2


@dataclass
class Relation:
    name: str
    path: list[tuple[float, float]]
    diamond: tuple[float, float, float, float]  # cx, cy, w, h
    labels: list[tuple[float, float, str, str]]  # x, y, teks, anchor


ENTITIES = [
    Entity("fasilitas", 300, 200, [("id_fasilitas", True), ("kode_fasilitas", False), ("nama", False)]),
    Entity("tarif_fasilitas", 900, 200, [("id_tarif_fasilitas", True), ("fasilitas_id", False), ("harga", False)]),
    Entity(
        "pemesanan_fasilitas",
        1500,
        200,
        [
            ("id_pemesanan_fasilitas", True),
            ("pemesanan_id", False),
            ("fasilitas_id", False),
            ("tarif_fasilitas_id", False),
        ],
    ),
    Entity("users", 300, 650, [("id_user", True), ("kode_pengguna", False), ("nama", False)]),
    Entity(
        "pemesanan",
        900,
        650,
        [
            ("id_pemesanan", True),
            ("kode_pemesanan", False),
            ("pengguna_id", False),
            ("dikonfirmasi_oleh", False),
            ("status", False),
        ],
    ),
    Entity(
        "riwayat_pemesanan",
        300,
        1050,
        [("id_riwayat_pemesanan", True), ("pemesanan_id", False), ("pengguna_id", False)],
    ),
    Entity(
        "pembayaran",
        900,
        1050,
        [("id_pembayaran", True), ("kode_pembayaran", False), ("pemesanan_id", False), ("dicatat_oleh", False)],
        fan_below=True,
    ),
    Entity("alternatif_jadwal", 1500, 1050, [("id_alternatif_jadwal", True), ("pemesanan_id", False)], fan_below=True),
    Entity("pengaturan_sistem", 1980, 650, [("id_pengaturan_sistem", True), ("kunci", False)]),
    Entity("kode_sequence", 1980, 890, [("prefix", True)]),
]

RELATIONS = [
    # fasilitas 1 : N tarif_fasilitas
    Relation(
        "memiliki",
        [(400, 200), (800, 200)],
        (600, 200, 130, 50),
        [(430, 187, "1", "start"), (770, 187, "N", "end")],
    ),
    # tarif_fasilitas 1 : N pemesanan_fasilitas
    Relation(
        "dirujuk",
        [(1000, 200), (1400, 200)],
        (1200, 200, 120, 50),
        # tarif_fasilitas_id pada pemesanan_fasilitas nullable
        [(1030, 187, "0..1", "start"), (1370, 187, "N", "end")],
    ),
    # fasilitas 1 : N pemesanan_fasilitas
    Relation(
        "menyediakan",
        [(260, 227), (260, 330), (1440, 330), (1440, 227)],
        (750, 330, 140, 50),
        # fasilitas_id pada pemesanan_fasilitas nullable: 0..1 fasilitas per rincian
        [(272, 313, "0..1", "start"), (1428, 313, "N", "end")],
    ),
    # pemesanan 1 : N pemesanan_fasilitas
    Relation(
        "memuat",
        [(1000, 635), (1200, 635), (1200, 380), (1520, 380), (1520, 227)],
        (1200, 520, 120, 50),
        [(1014, 623, "1", "start"), (1534, 250, "N", "start")],
    ),
    # users 1 : N pemesanan (mengajukan)
    Relation(
        "mengajukan",
        [(400, 635), (800, 635)],
        (520, 635, 120, 40),
        [(414, 621, "1", "start"), (786, 621, "N", "end")],
    ),
    # users 0..1 : N pemesanan (mengonfirmasi)
    Relation(
        "mengonfirmasi",
        [(400, 665), (800, 665)],
        (700, 665, 120, 40),
        [(414, 681, "0..1", "start"), (786, 681, "N", "end")],
    ),
    # users 0..1 : N riwayat_pemesanan. Keluar lebih rendah daripada relasi
    # pembayaran agar jalur luar tidak memotong jalur dalam.
    Relation(
        "mencatat\nriwayat",
        [(200, 668), (150, 668), (150, 1050), (200, 1050)],
        (150, 760, 120, 50),
        [(186, 682, "0..1", "end"), (186, 1058, "N", "end")],
    ),
    # pemesanan 1 : N riwayat_pemesanan, keluar dari sisi bawah entitas lalu
    # berbelok di atas pembayaran agar tidak memotong tabel tersebut.
    Relation(
        "memiliki",
        [(830, 677), (830, 980), (780, 980), (780, 1050), (400, 1050)],
        (830, 940, 120, 44),
        [(816, 700, "1", "start"), (414, 1043, "N", "start")],
    ),
    # pemesanan 1 : N alternatif_jadwal
    Relation(
        "menawarkan",
        [(1000, 665), (1500, 665), (1500, 1023)],
        (1500, 850, 120, 50),
        [(1014, 653, "1", "start"), (1514, 1006, "N", "start")],
    ),
    # pemesanan 1 : 0..1 pembayaran
    Relation(
        "dibayar",
        [(900, 677), (900, 1023)],
        (900, 850, 110, 50),
        [(914, 700, "1", "start"), (914, 1000, "0..1", "start")],
    ),
    # users 0..1 : N pembayaran, keluar lebih tinggi lalu menyusuri tepi luar
    Relation(
        "mencatat\npembayaran",
        [(200, 632), (80, 632), (80, 1200), (1120, 1200), (1120, 1050), (1000, 1050)],
        (500, 1200, 150, 56),
        [(186, 620, "0..1", "end"), (1014, 1043, "N", "start")],
    ),
]


def attr_geometry(entity: Entity) -> list[tuple[float, float, float, str, bool]]:
    """Posisi elips atribut dalam satu baris: (cx, cy, rx, teks, primary)."""
    widths = [text_width(text, 10) + 26 for text, _ in entity.attributes]
    total = sum(widths) + ATTR_GAP * (len(widths) - 1)
    x = entity.x - total / 2
    y = entity.bottom + 70 if entity.fan_below else entity.top - 70
    row: list[tuple[float, float, float, str, bool]] = []
    for (text, primary), width in zip(entity.attributes, widths):
        row.append((x + width / 2, y, width / 2, text, primary))
        x += width + ATTR_GAP
    return row


def draw_attributes(canvas: Canvas, entity: Entity) -> None:
    target_y = entity.bottom if entity.fan_below else entity.top
    for cx, cy, rx, text, primary in attr_geometry(entity):
        canvas.line([(cx, cy), (entity.x, target_y)], width=0.9)
        canvas.ellipse(cx, cy, rx, ATTR_RY)
        if primary:
            canvas.underlined_text(cx, cy + 3.5, text, size=10)
        else:
            canvas.text(cx, cy + 3.5, text, size=10)


def draw_entity(canvas: Canvas, entity: Entity) -> None:
    canvas.rect(entity.left, entity.top, ENTITY_W, ENTITY_H, stroke=1.8)
    canvas.text(entity.x, entity.y + 4.5, entity.name, size=12, bold=True)


def main() -> None:
    canvas = Canvas(2160, 1440)

    canvas.text(
        1080,
        40,
        "ERD (Entity Relationship Diagram) Notasi Chen — Basis Data WPL Bogor",
        size=15,
        bold=True,
    )

    for entity in ENTITIES:
        draw_attributes(canvas, entity)
    for entity in ENTITIES:
        draw_entity(canvas, entity)

    for relation in RELATIONS:
        canvas.line(relation.path, width=1.2)
        cx, cy, width, height = relation.diamond
        canvas.diamond(cx, cy, width, height)
        canvas.text(cx, cy + 3.5, relation.name, size=9.5, white_background=True)
        for x, y, label, anchor in relation.labels:
            canvas.text(x, y, label, size=10, anchor=anchor, white_background=True)

    canvas.text(40, 1370, "Keterangan:", size=10, bold=True, anchor="start")
    canvas.text(
        40,
        1392,
        "Atribut bergaris bawah adalah primary key. Kardinalitas ditulis pada kedua sisi "
        "relasi (notasi Chen).",
        size=10,
        anchor="start",
    )
    canvas.text(
        40,
        1414,
        "Tabel pengaturan_sistem dan kode_sequence tidak memiliki relasi karena tidak "
        "mempunyai foreign key.",
        size=10,
        anchor="start",
    )

    canvas.save(OUT)
    print(f"ERD Chen  -> {OUT}")


if __name__ == "__main__":
    main()
