"""Perkakas kecil untuk menggambar diagram basis data sebagai SVG.

Dipakai oleh ``erd-chen.py`` dan ``lrs.py``. Semua koordinat memakai satuan
piksel SVG (96 DPI). Hasil SVG kemudian dikonversi ke PNG 300 DPI oleh
``scripts/render-diagrams.sh``.
"""

from __future__ import annotations

from dataclasses import dataclass, field
from pathlib import Path
from xml.sax.saxutils import escape

from PIL import ImageFont

FONT_REGULAR = "/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf"
FONT_BOLD = "/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf"

_font_cache: dict[tuple[str, int], ImageFont.FreeTypeFont] = {}


def text_width(text: str, size: int = 12, bold: bool = False) -> float:
    key = (FONT_BOLD if bold else FONT_REGULAR, size)
    if key not in _font_cache:
        _font_cache[key] = ImageFont.truetype(key[0], size)
    return _font_cache[key].getlength(text)


@dataclass
class Label:
    x: float
    y: float
    text: str
    size: int = 11
    bold: bool = False
    anchor: str = "middle"
    white_background: bool = True


@dataclass
class Canvas:
    width: int
    height: int
    shapes: list[str] = field(default_factory=list)

    def _add(self, markup: str) -> None:
        self.shapes.append(markup)

    def rect(
        self,
        x: float,
        y: float,
        w: float,
        h: float,
        *,
        stroke: float = 1.4,
        fill: str = "white",
        dashed: bool = False,
    ) -> None:
        dash = ' stroke-dasharray="5 4"' if dashed else ""
        self._add(
            f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" '
            f'fill="{fill}" stroke="black" stroke-width="{stroke}"{dash}/>'
        )

    def ellipse(self, cx: float, cy: float, rx: float, ry: float, *, stroke: float = 1.1) -> None:
        self._add(
            f'<ellipse cx="{cx:.1f}" cy="{cy:.1f}" rx="{rx:.1f}" ry="{ry:.1f}" '
            f'fill="white" stroke="black" stroke-width="{stroke}"/>'
        )

    def diamond(self, cx: float, cy: float, w: float, h: float, *, stroke: float = 1.3) -> None:
        points = (
            f"{cx:.1f},{cy - h / 2:.1f} {cx + w / 2:.1f},{cy:.1f} "
            f"{cx:.1f},{cy + h / 2:.1f} {cx - w / 2:.1f},{cy:.1f}"
        )
        self._add(
            f'<polygon points="{points}" fill="white" stroke="black" '
            f'stroke-width="{stroke}" stroke-linejoin="miter"/>'
        )

    def line(
        self,
        points: list[tuple[float, float]],
        *,
        width: float = 1.2,
        dashed: bool = False,
        arrow: bool = False,
        marker_id: str = "arrow",
    ) -> None:
        path = " ".join(
            f"{'M' if index == 0 else 'L'} {x:.1f} {y:.1f}"
            for index, (x, y) in enumerate(points)
        )
        dash = ' stroke-dasharray="5 4"' if dashed else ""
        end = f' marker-end="url(#{marker_id})"' if arrow else ""
        self._add(
            f'<path d="{path}" fill="none" stroke="black" stroke-width="{width}"'
            f' stroke-linejoin="miter" stroke-linecap="butt"{dash}{end}/>'
        )

    def text(
        self,
        x: float,
        y: float,
        text: str,
        *,
        size: int = 12,
        bold: bool = False,
        anchor: str = "middle",
        white_background: bool = False,
        padding: float = 3.0,
    ) -> None:
        lines = text.split("\n")
        line_height = size + 3
        start_y = y - (len(lines) - 1) * line_height / 2
        for index, line in enumerate(lines):
            line_y = start_y + index * line_height
            if white_background:
                width = text_width(line, size, bold)
                left = {
                    "start": x,
                    "middle": x - width / 2,
                    "end": x - width,
                }[anchor]
                self._add(
                    f'<rect x="{left - padding:.1f}" y="{line_y - size + 1:.1f}" '
                    f'width="{width + padding * 2:.1f}" height="{size + 5:.1f}" '
                    f'fill="white" stroke="none"/>'
                )
            weight = "bold" if bold else "normal"
            decoration = ' text-decoration="underline"' if False else ""
            self._add(
                f'<text x="{x:.1f}" y="{line_y:.1f}" font-family="Liberation Sans" '
                f'font-size="{size}" font-weight="{weight}" '
                f'text-anchor="{anchor}" fill="black"{decoration}>{escape(line)}</text>'
            )

    def underlined_text(
        self,
        x: float,
        y: float,
        text: str,
        *,
        size: int = 11,
        anchor: str = "middle",
    ) -> None:
        self.text(x, y, text, size=size, anchor=anchor)
        width = text_width(text, size)
        left = {"start": x, "middle": x - width / 2, "end": x - width}[anchor]
        self._add(
            f'<path d="M {left:.1f} {y + 3:.1f} L {left + width:.1f} {y + 3:.1f}" '
            f'stroke="black" stroke-width="1"/>'
        )

    def svg(self) -> str:
        defs = (
            "<defs>"
            '<marker id="arrow" viewBox="0 0 10 10" refX="10" refY="5" '
            'markerWidth="7" markerHeight="7" orient="auto-start-reverse">'
            '<path d="M 0 0 L 10 5 L 0 10 z" fill="black"/>'
            "</marker>"
            '<marker id="dot" viewBox="0 0 10 10" refX="5" refY="5" '
            'markerWidth="6" markerHeight="6">'
            '<circle cx="5" cy="5" r="4" fill="white" stroke="black" stroke-width="1.5"/>'
            "</marker>"
            "</defs>"
        )
        return (
            f'<svg xmlns="http://www.w3.org/2000/svg" width="{self.width}" '
            f'height="{self.height}" viewBox="0 0 {self.width} {self.height}">\n'
            f'<rect x="0" y="0" width="{self.width}" height="{self.height}" fill="white"/>\n'
            f"{defs}\n" + "\n".join(self.shapes) + "\n</svg>\n"
        )

    def save(self, path: Path) -> None:
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text(self.svg(), encoding="utf-8")
