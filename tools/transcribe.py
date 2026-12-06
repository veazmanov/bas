#!/usr/bin/env python3
"""
One-off transcription of the readings into page-numbered plaintext.

Scanned PDFs are OCR'd with Tesseract (300 dpi, two-page spreads split in
half). Born-digital PDFs use their own text layer, which is cleaner than
OCR. Every page is written out under a marker line carrying the page number
as printed in the source, so Bas can cite pages:

    === p. 685 ===

Usage (from the repo root):

    python3 tools/transcribe.py ~/Zotero/storage            # all readings
    python3 tools/transcribe.py ~/Zotero/storage hempel-1962

Output goes to resources/readings/texts/<slug>.txt (the private texts repo). Metadata lives separately in
resources/readings/readings.json (edit by hand). Needs poppler (pdftoppm,
pdftotext, pdfinfo) and tesseract on PATH.
"""

import json
import re
import subprocess
import sys
import tempfile
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "resources" / "readings" / "texts"

# mode:   "ocr" (scan) or "text" (born-digital text layer)
# split:  each PDF page is a two-page spread
# skip:   logical pages (after splitting, 1-based) that are not part of the reading
# junk:   extra line patterns to drop for this source (running heads etc.)
# first:  printed page number of the first logical page; None = manuscript,
#         numbered from 1 by PDF page
# numbers: instead of first/skip, the printed page number(s) on each PDF page,
#         in order: a number, or for a spread a (left, right) pair; None for a
#         page (or half) that is not part of the reading. PDF pages with no
#         numbers are not even rendered. For excerpts that jump (a prologue and
#         a chapter) and scans with duplicated or blank spreads.
SOURCES = {
    "hempel-1962": dict(pdf="RQIR3UIQ", mode="ocr", split=True, first=684, skip=[1, 12]),
    "van-fraassen-1977": dict(pdf="HUNR6Q83", mode="ocr", split=False, first=142, skip=[1]),
    "woodward-2003": dict(pdf="B3XHLL6H", mode="text", split=False, first=9, skip=[]),
    "fagan-2024": dict(pdf="6QJRUECL", mode="text", split=False, first=431, skip=[1, 2]),
    "roth-1989": dict(pdf="H2UV2RAY", mode="ocr", split=False, first=448, skip=[1]),
    "woody-2015": dict(pdf="XNYYGVS9", mode="text", split=False, first=79, skip=[]),
    "ben-menahem-2018": dict(pdf="Z2Y6K23U", mode="text", split=False, first=1, skip=[]),
    "pearl-2001": dict(pdf="8UWDLE6M", mode="text", split=False, first=19, skip=[]),
    "maziarz-2024": dict(pdf="FLD7LJZS", mode="text", split=False, first=None, skip=[]),
    "van-fraassen-1980": dict(pdf="ZNJQ7829", mode="ocr", split=True, first=1064, skip=[]),
    "ladyman-2018": dict(pdf="NZ2JNW8B", mode="text", split=False, first=98, skip=[1]),
    "ismael-2014": dict(pdf="HNM7I9HU", mode="text", split=False, first=None, skip=[]),  # manuscript, superseded
    "ismael-2018": dict(pdf="Y55E7MMM", mode="text", split=False, first=168, skip=[],
                        junk=[r"^C ausa l C on t e n t", r"^J e na n n I ?sm a e l$", r"^\d{3}$"]),

    # History of Knowledge II (HOK II)
    "secord-2024": dict(pdf="MMZSRP3U", mode="text", split=False, first=17, skip=[]),
    "eskildsen-2008": dict(pdf="6LJQSRPM", mode="text", split=False, first=425, skip=[]),
    "alder-2002": dict(pdf="TBFB4MIB", mode="ocr", split=True, numbers=[
        None, (None, 1), (2, 3), (4, 5), (6, 7), (8, 9), (10, None),
        *[(n, n + 1) for n in range(132, 168, 2)], (168, None)]),
    "trouillot-2015": dict(pdf="LJJZDQ9T", mode="ocr", split=True, numbers=[
        None, (None, 31), *[(n, n + 1) for n in range(32, 70, 2)]]),
    "grafton-1999": dict(pdf="AKEQRFKM", mode="ocr", split=True, numbers=[
        None, (None, 223), *[x for n in range(224, 236, 2) for x in ((n, n + 1), None)]]),
    "said-2003": dict(pdf="NVJ888WU", mode="ocr", split=True, numbers=[
        None, (None, 1), *[(n, n + 1) for n in range(2, 28, 2)], (28, None),
        (None, 149), *[(n, n + 1) for n in range(150, 166, 2)], (166, None)]),
    "raj-2007": dict(pdf="H5R5DH66", mode="ocr", split=True, numbers=[
        None, (None, 139), *[(n, n + 1) for n in range(140, 158, 2)], (158, None),
        (None, 223), *[(n, n + 1) for n in range(224, 234, 2)], (234, None)]),
}

# Lines that are download stamps, print-shop slugs and the like, never text.
JUNK = [
    re.compile(r"^This content downloaded from", re.I),
    re.compile(r"^All use subject to", re.I),
    re.compile(r"JSTOR", re.I),
    re.compile(r"^BK-TandF-"),
    re.compile(r"EBSCO", re.I),
    re.compile(r"^Copyright © \d{4}\. Princeton", re.I),
    re.compile(r"^Account: ", re.I),
    re.compile(r"All rights reserved\. May not be reproduced", re.I),
    re.compile(r"^Copyright ©|^\d{4}\. Princeton University Press\.$", re.I),
    re.compile(r"applicable copyright law\.?$", re.I),
    re.compile(r"^\d{1,3}(\.\d{1,3}){3} on \w{3}, \d{1,2} \w{3} \d{4} [\d:]+ UTC$"),  # JSTOR download stamp
    re.compile(r"ProQuest Ebook Central"),  # ProQuest footer, three lines
    re.compile(r"^Created from \w+ on \d{4}-\d\d-\d\d"),
    re.compile(r"^The .+, edited by .+ Press,$"),
    re.compile(r"Published online by Cambridge University Press"),
    re.compile(r"^https://doi\.org/10\.1017/"),
    re.compile(r"Cambridge Core terms of use|cambridge\.org/core/terms", re.I),
    re.compile(r"^Downloaded from https?:/+(www\.)?cambridge\.org", re.I),
]


def run(*cmd: str) -> str:
    return subprocess.run(cmd, check=True, capture_output=True, text=True).stdout


def pdf_path(storage: Path, key: str) -> Path:
    return next((storage / key).glob("*.pdf"))


def find_gutter(png: Path) -> int:
    """x position of the fold in a two-page spread. OCR the whole spread once
    for word boxes and take the middle of the widest strip, in the middle
    half of the text, that no word crosses. (Scans vary: some are rotated,
    some include the scanner bed, so the fold is rarely the image centre.)"""
    tsv = run("tesseract", str(png), "-", "--psm", "3", "tsv")
    boxes = []
    for row in tsv.splitlines()[1:]:
        f = row.split("\t")
        if len(f) == 12 and f[0] == "5" and f[11].strip() and float(f[10]) > 30:
            left, width = int(f[6]), int(f[8])
            if width < 600:
                boxes.append((left, left + width))
    lo_text, hi_text = min(l for l, _ in boxes), max(r for _, r in boxes)
    span = hi_text - lo_text
    lo, hi = lo_text + span // 4, hi_text - span // 4
    covered = [False] * (hi_text + 1)
    for l, r in boxes:
        for x in range(l, r + 1):
            covered[x] = True
    best, start = (0, (lo + hi) // 2), None
    for x in range(lo, hi + 1):
        if not covered[x] and start is None:
            start = x
        if (covered[x] or x == hi) and start is not None:
            if x - start > best[0]:
                best = (x - start, (start + x) // 2)
            start = None
    return best[1]


def ocr_image(png: Path) -> str:
    return run("tesseract", str(png), "-", "--psm", "3", "-l", "eng")


def logical_pages(pdf: Path, cfg: dict, tmp: Path) -> list[str | None]:
    n = int(re.search(r"Pages:\s+(\d+)", run("pdfinfo", str(pdf))).group(1))
    pages: list[str | None] = []
    wanted = cfg.get("numbers")
    for p in range(1, n + 1):
        if wanted is not None:
            want = wanted[p - 1] if p <= len(wanted) else None
            halves = want if isinstance(want, tuple) else (want,)
            if all(h is None for h in halves):
                pages.extend([None] * (2 if cfg["split"] else 1))
                continue
        if cfg["mode"] == "text":
            pages.append(run("pdftotext", "-f", str(p), "-l", str(p), str(pdf), "-"))
            continue
        stem = tmp / f"p{p:03d}"
        subprocess.run(
            ["pdftoppm", "-r", "300", "-gray", "-f", str(p), "-l", str(p),
             "-singlefile", "-png", str(pdf), str(stem)],
            check=True,
        )
        png = stem.with_suffix(".png")
        if not cfg["split"]:
            pages.append(ocr_image(png))
            continue
        img = Image.open(png)
        gutter = find_gutter(png)
        for i, box in enumerate([(0, 0, gutter, img.height), (gutter, 0, img.width, img.height)]):
            half = tmp / f"p{p:03d}-{i}.png"
            img.crop(box).save(half)
            pages.append(ocr_image(half))
    return pages


def is_running_head(line: str, number: int | None) -> bool:
    if number is None or len(line) > 110:
        return False
    return re.search(rf"(^|\D){number}(\D|$)", line) is not None


def clean(text: str, number: int | None, extra: list[str] = ()) -> str:
    junk = JUNK + [re.compile(x) for x in extra]
    lines = [l.rstrip() for l in text.replace("\f", "").splitlines()]
    lines = [l for l in lines if not any(j.search(l) for j in junk)]
    # Drop a running head or folio: the first or last non-empty line if it
    # carries the printed page number.
    nonempty = [i for i, l in enumerate(lines) if l.strip()]
    for idx in (nonempty[:1] + nonempty[-1:]) if nonempty else []:
        if is_running_head(lines[idx].strip(), number):
            lines[idx] = ""
    text = "\n".join(lines)
    text = text.replace("\u00ad", "")  # soft hyphens
    text = text.replace("ﬁ", "fi").replace("ﬂ", "fl").replace("ﬀ", "ff")
    text = re.sub(r"(\w)-\n\s*(\w)", r"\1\2", text)       # rejoin hyphenated breaks
    text = re.sub(r"[ \t]+", " ", text)
    # A footnote number glued to its note ("8Clearly, ..." -> "8 Clearly, ...").
    text = re.sub(r"(?m)^(\d{1,2})([A-Z][a-z])", r"\1 \2", text)
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()


def transcribe(storage: Path, slug: str) -> None:
    cfg = SOURCES[slug]
    pdf = pdf_path(storage, cfg["pdf"])
    with tempfile.TemporaryDirectory() as t:
        pages = logical_pages(pdf, cfg, Path(t))
    out = []
    for i, raw in enumerate(pages, start=1):
        if i in cfg.get("skip", []) or raw is None:
            continue
        number = None if cfg.get("first") is None else cfg["first"] + i - 1
        label = f"ms. p. {i}" if number is None else f"p. {number}"
        out.append(f"=== {label} ===\n\n{clean(raw, number, cfg.get("junk", []))}\n")
    if cfg.get("numbers") is not None:
        out = []
        flat = [x for w in cfg["numbers"] for x in (w if isinstance(w, tuple) else ((w, None) if cfg["split"] else (w,)))]
        for raw, number in zip(pages, flat):
            if raw is None or number is None:
                continue
            out.append(f"=== p. {number} ===\n\n{clean(raw, number, cfg.get("junk", []))}\n")
    OUT.mkdir(parents=True, exist_ok=True)
    (OUT / f"{slug}.txt").write_text("\n".join(out))
    print(f"{slug}: {len(out)} pages")


if __name__ == "__main__":
    storage = Path(sys.argv[1]).expanduser()
    slugs = sys.argv[2:] or list(SOURCES)
    for s in slugs:
        transcribe(storage, s)
