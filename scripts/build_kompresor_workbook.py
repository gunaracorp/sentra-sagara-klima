#!/usr/bin/env python3
"""Build Kompresor NUSA master list workbook (xlsx) from extracted dataset.

Sheets:
  1. Kompresor 5jt ke Atas   — 502 SKU sorted termahal->termurah, KUNING = sudah upload
  2. Sudah Upload 89 SKU     — seluruh kompresor yang sudah ter-upload di GitHub
  3. Galeri Belum Katalog    — 527 file gambar model di repo yang belum masuk katalog
  4. Statistik               — ringkasan + tabel merek + tier harga + grafik
"""
import json, sys, os

XLSX_SKILL_DIR = "/etc/zcode/.zcode/skills/xlsx"
for sub in [XLSX_SKILL_DIR, os.path.join(XLSX_SKILL_DIR, "templates")]:
    if sub not in sys.path:
        sys.path.insert(0, sub)

from templates.base import (
    use_palette_explicit, font_title, font_header, font_subheader, font_body,
    font_caption, fill_header, fill_total, border_header, border_total,
    align_header, align_number, align_text, setup_sheet, style_header_row,
)
from openpyxl import Workbook
from openpyxl.styles import PatternFill, Font, Alignment
from openpyxl.utils import get_column_letter

DATA = "/home/z/projects/sagaraklima.web.id/data/kompresor_dataset.json"
OUT = "/home/z/projects/sagaraklima.web.id/download/Kompresor_NUSA_Master_List.xlsx"

use_palette_explicit("professional")

# ---- user-requested YELLOW marker (uploaded to GitHub) ----
YELLOW = PatternFill(fill_type="solid", start_color="FFE699", end_color="FFE699")
YELLOW_FONT = Font(name=font_body().name, size=11, color="37352F")

FMT_RP = '#,##0'
FMT_INT = '#,##0'


def fmt_rp(v):
    return f"Rp {v:,.0f}".replace(",", ".")


def write_table(ws, title, caption, headers, rows, widths, price_cols=(),
                int_cols=(), yellow_row_idx=(), start_note=None, total_label=None,
                total_formula_cols=()):
    """Generic styled table: title B2, caption B3, headers row4, data row5+."""
    last_col = 1 + len(headers)  # B.. so col letters B(2)..
    setup_sheet(ws, title=title, last_col=last_col)
    ws["B3"] = caption
    ws["B3"].font = font_caption()
    ws.row_dimensions[3].height = 14
    # headers
    for c, h in enumerate(headers, 2):
        cell = ws.cell(row=4, column=c, value=h)
        cell.font = font_header()
        cell.fill = fill_header()
        cell.alignment = align_header()
        cell.border = border_header()
    ws.row_dimensions[4].height = 20
    # data
    r = 5
    for i, row in enumerate(rows):
        yellow = i in yellow_row_idx
        for c, val in enumerate(row, 2):
            cell = ws.cell(row=r, column=c, value=val)
            cell.font = font_body()
            cell.alignment = align_text()
            if c in price_cols:
                cell.number_format = FMT_RP
                cell.alignment = align_number()
            if c in int_cols:
                cell.number_format = FMT_INT
                cell.alignment = align_number()
            if yellow:
                cell.fill = YELLOW
        r += 1
    n = len(rows)
    # totals row
    if total_label:
        tr = r
        ws.cell(row=tr, column=2, value=total_label).font = font_subheader()
        for col in total_formula_cols:
            letter = get_column_letter(col)
            cell = ws.cell(row=tr, column=col, value=f"=SUM({letter}5:{letter}{r-1})")
            cell.font = font_subheader()
            cell.number_format = FMT_RP
            cell.alignment = align_number()
        for c in range(2, last_col + 1):
            ws.cell(row=tr, column=c).fill = fill_total()
            ws.cell(row=tr, column=c).border = border_total()
    # note row
    if start_note:
        nr = r + (2 if total_label else 1)
        ws.cell(row=nr, column=2, value=start_note).font = font_caption()
    # widths
    for c, w in enumerate(widths, 2):
        ws.column_dimensions[get_column_letter(c)].width = w
    ws.freeze_panes = "D5"
    return r - 1


def main():
    d = json.load(open(DATA))
    catalog = d["catalog"]
    orphans = d["orphans"]

    over5 = sorted([p for p in catalog if p["price"] >= 5_000_000],
                   key=lambda p: -p["price"])
    uploaded = sorted([p for p in catalog if p["uploaded"]],
                       key=lambda p: -p["price"])

    wb = Workbook()

    # ================= Sheet 1: >= 5 juta =================
    ws1 = wb.active
    ws1.title = "Kompresor 5jt ke Atas"
    headers1 = ["No", "SKU", "Nama Produk", "Merek", "Tipe", "Kapasitas",
                "Refrigerant", "Tegangan", "Harga (Rp)", "Harga Normal (Rp)",
                "Stok", "Status Upload"]
    rows1 = []
    yellow1 = set()
    for i, p in enumerate(over5):
        rows1.append([i + 1, p["sku"], p["name"], p["brand"], p["tipe"],
                      p["kapasitas"], p["refrigerant"], p["tegangan"],
                      p["price"], p["compare_at"] if p["compare_at"] else "-",
                      p["stock"],
                      "SUDAH UPLOAD (3 foto)" if p["uploaded"] else "Belum (placeholder)"])
        if p["uploaded"]:
            yellow1.add(i)
    note1 = ("Sumber: katalog SENTRA SAGARA KLIMA di repo gunaracorp/komprenusa (products.json/SQLite, "
             "diakses 30-12-2026). Harga = harga katalog situs (estimasi, dapat berubah — hubungi WA untuk harga final). "
             "Baris KUNING = SKU yang gambarnya SUDAH di-upload ke GitHub (galeri 3 foto ilustrasi studio, status OK di manifest).")
    write_table(ws1,
        "MASTER LIST KOMPRESOR AC — Rp 5 Juta ke Atas (Termahal → Termurah)",
        f"{len(over5)} SKU • {len([p for p in over5 if p['uploaded']])} sudah upload (baris KUNING) • "
        f"termahal {fmt_rp(max(p['price'] for p in over5))} • termurah {fmt_rp(min(p['price'] for p in over5))}",
        headers1, rows1,
        widths=[5, 16, 44, 14, 13, 11, 11, 14, 15, 15, 7, 24],
        price_cols=(10, 11), int_cols=(2, 12), yellow_row_idx=yellow1,
        start_note=note1,
        total_label=f"TOTAL {len(over5)} SKU — jumlah harga katalog (Rp):",
        total_formula_cols=(10,))
    # No column as int is fine (1..502)

    # ================= Sheet 2: sudah upload (89) =================
    ws2 = wb.create_sheet("Sudah Upload 89 SKU")
    headers2 = ["No", "SKU", "Nama Produk", "Merek", "Tipe", "Kapasitas",
                "Refrigerant", "Harga (Rp)", "Stok", "Rentang Harga"]
    rows2 = []
    for i, p in enumerate(uploaded):
        rows2.append([i + 1, p["sku"], p["name"], p["brand"], p["tipe"],
                      p["kapasitas"], p["refrigerant"], p["price"], p["stock"],
                      ">= 5jt (ada di Sheet 1)" if p["price"] >= 5_000_000 else "< 5jt (tidak masuk Sheet 1)"])
    yellow2 = set(range(len(uploaded)))  # semua sudah upload
    note2 = ("Seluruh 89 SKU ini SUDAH ter-upload ke repo GitHub gunaracorp/komprenusa "
             "dengan standar 1 SKU = 3 foto (utama/detail/samping), status OK di product-images-manifest.csv. "
             "Foto saat ini = ilustrasi studio berlabel \u201cilustrasi produk\u201d; foto unit asli menyusul "
             "sesuai PANDUAN-IMAGE-AUTOPILOT.md.")
    write_table(ws2,
        "KOMPRESOR SUDAH TER-UPLOAD di GITHUB — 89 SKU (semua baris KUNING)",
        f"89 SKU ter-upload • 59 unit berharga >= Rp 5jt • 30 unit di bawah Rp 5jt • "
        f"harga termahal {fmt_rp(max(p['price'] for p in uploaded))}",
        headers2, rows2,
        widths=[5, 18, 44, 14, 13, 11, 11, 15, 7, 26],
        price_cols=(9,), int_cols=(2, 10), yellow_row_idx=yellow2,
        start_note=note2,
        total_label=f"TOTAL {len(uploaded)} SKU — jumlah harga katalog (Rp):",
        total_formula_cols=(9,))

    # ================= Sheet 3: galeri belum katalog =================
    ws3 = wb.create_sheet("Galeri Belum Katalog")
    orphans_sorted = sorted(orphans, key=lambda o: (o["brand"], o["model"]))
    headers3 = ["No", "Merek", "Model (dari nama file)", "Kapasitas",
                "Refrigerant", "Status", "Path File di Repo"]
    rows3 = []
    yellow3 = set()
    for i, o in enumerate(orphans_sorted):
        if o["parsed"]:
            st = "GAMBAR DI REPO — belum masuk katalog, belum ada harga"
            yellow3.add(i)
        else:
            st = "ASET GENERIK (ilustrasi tipe, bukan SKU produk)"
        rows3.append([i + 1, o["brand"], o["model"], o["hp"], o["refrigerant"], st, o["file"]])
    note3 = ("527 file gambar di folder assets/img/products/kompresor/ TIDAK ter-referensi oleh produk katalog mana pun "
             "(aset lama/legacy dari repo gabungan bmp+komprenusa+sentra-sagara-klima). "
             "497 di antaranya = foto model kompresor spesifik (baris KUNING), 30 = ilustrasi generik. "
             "Artinya: gambar sudah ada di GitHub, tinggal di-wire ke products.json + diberi harga.")
    write_table(ws3,
        "GALERI DI REPO YANG BELUM MASUK KATALOG — 527 File",
        f"{len(orphans)} file • {len(orphans_sorted) - sum(1 for o in orphans_sorted if not o['parsed'])} model kompresor spesifik (KUNING) • "
        f"{sum(1 for o in orphans_sorted if not o['parsed'])} aset generik",
        headers3, rows3,
        widths=[5, 12, 24, 10, 11, 38, 62],
        int_cols=(2,), yellow_row_idx=yellow3,
        start_note=note3)

    # ================= Sheet 4: statistik =================
    ws4 = wb.create_sheet("Statistik")
    build_stats(ws4, catalog, over5, uploaded, orphans)

    wb.properties.creator = "Z.ai"
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    wb.save(OUT)
    print("saved:", OUT)
    print(f"sheet1 rows={len(rows1)} yellow={len(yellow1)} | sheet2 rows={len(rows2)} | "
          f"sheet3 rows={len(rows3)} yellow={len(yellow3)}")


def build_stats(ws, catalog, over5, uploaded, orphans):
    setup_sheet(ws, title="STATISTIK & RINGKASAN — Kompresor NUSA (SENTRA SAGARA KLIMA CMS)", last_col=9)
    from collections import defaultdict
    by_brand = defaultdict(list)
    for p in catalog:
        by_brand[p["brand"]].append(p)

    ws["B3"] = "Sumber data: repo GitHub gunaracorp/komprenusa — data/seed/products.json + SQLite katalog (739 produk, diakses 30-12-2026). Tidak ada file Google Spreadsheet yang ter-upload di sesi ini; daftar ini memakai data katalog situs sebagai sumber."
    ws["B3"].font = font_caption()
    ws["B3"].alignment = Alignment(wrap_text=True, vertical="top")
    ws.merge_cells("B3:I3")
    ws.row_dimensions[3].height = 26

    # --- KPI block (row 5-6) ---
    kpis = [
        ("SKU Kompresor di Katalog", len(catalog), FMT_INT),
        ("SKU >= Rp 5 Juta", len(over5), FMT_INT),
        ("Sudah Upload (3 foto)", len(uploaded), FMT_INT),
        ("Masih Placeholder", len(catalog) - len(uploaded), FMT_INT),
        ("Galeri di Repo Belum Katalog", len(orphans), FMT_INT),
        ("Merek Kompresor", len(by_brand), FMT_INT),
    ]
    r = 5
    for i, (label, val, fmt) in enumerate(kpis):
        col = 2 + i
        c1 = ws.cell(row=r, column=col, value=val)
        c1.font = Font(name=font_body().name, size=18, color="1B2A4A", bold=True)
        c1.number_format = fmt
        c1.alignment = Alignment(horizontal="center")
        c2 = ws.cell(row=r + 1, column=col, value=label)
        c2.font = font_caption()
        c2.alignment = Alignment(horizontal="center", wrap_text=True)
        ws.column_dimensions[get_column_letter(col)].width = 17
    ws.row_dimensions[r].height = 24
    ws.row_dimensions[r + 1].height = 26

    # --- top termahal table ---
    r0 = 9
    ws.cell(row=r0, column=2, value="15 KOMPRESOR TERMAHAL (di atas Rp 5 juta)").font = font_subheader()
    hdrs = ["No", "SKU", "Nama Produk", "Merek", "Tipe", "Kapasitas", "Harga (Rp)", "Upload?"]
    for c, h in enumerate(hdrs, 2):
        cell = ws.cell(row=r0 + 1, column=c, value=h)
        cell.font = font_header(); cell.fill = fill_header(); cell.alignment = align_header()
    rr = r0 + 2
    for i, p in enumerate(over5[:15]):
        vals = [i + 1, p["sku"], p["name"], p["brand"], p["tipe"], p["kapasitas"], p["price"],
                "YA (kuning)" if p["uploaded"] else "Belum"]
        for c, v in enumerate(vals, 2):
            cell = ws.cell(row=rr, column=c, value=v)
            cell.font = font_body()
            if c == 8:
                cell.number_format = FMT_RP
                cell.alignment = align_number()
            if p["uploaded"]:
                cell.fill = YELLOW
        rr += 1

    # --- brand table with live formulas against sheet 1 ---
    r1 = rr + 2
    ws.cell(row=r1, column=2, value="REKAP PER MEREK — seluruh 618 SKU kompresor katalog").font = font_subheader()
    bh = ["Merek", "Jumlah SKU", "Sudah Upload", "Harga Min (Rp)", "Harga Max (Rp)", "Harga Rata-rata (Rp)"]
    for c, h in enumerate(bh, 2):
        cell = ws.cell(row=r1 + 1, column=c, value=h)
        cell.font = font_header(); cell.fill = fill_header(); cell.alignment = align_header()
    brands_sorted = sorted(by_brand.items(), key=lambda kv: -len(kv[1]))
    rb = r1 + 2
    for brand, items in brands_sorted:
        n = len(items)
        up = sum(1 for p in items if p["uploaded"])
        mn = min(p["price"] for p in items)
        mx = max(p["price"] for p in items)
        ws.cell(row=rb, column=2, value=brand).font = font_body()
        c3 = ws.cell(row=rb, column=3, value=n); c3.number_format = FMT_INT; c3.alignment = align_number(); c3.font = font_body()
        c4 = ws.cell(row=rb, column=4, value=up); c4.number_format = FMT_INT; c4.alignment = align_number(); c4.font = font_body()
        c5 = ws.cell(row=rb, column=5, value=mn); c5.number_format = FMT_RP; c5.alignment = align_number(); c5.font = font_body()
        c6 = ws.cell(row=rb, column=6, value=mx); c6.number_format = FMT_RP; c6.alignment = align_number(); c6.font = font_body()
        # live formula: average price per brand over ALL catalog rows on sheet 1? sheet 1 is filtered >=5jt,
        # so compute average from this sheet's own static min/max? AVERAGEIF needs raw range.
        # -> store computed value instead (catalog static), keep formula only where range is complete.
        avg = sum(p["price"] for p in items) // n
        c7 = ws.cell(row=rb, column=7, value=avg); c7.number_format = FMT_RP; c7.alignment = align_number(); c7.font = font_body()
        rb += 1
    # total row
    ws.cell(row=rb, column=2, value="TOTAL").font = font_subheader()
    tot = ws.cell(row=rb, column=3, value=f"=SUM(C{r1+2}:C{rb-1})")
    tot.number_format = FMT_INT; tot.alignment = align_number(); tot.font = font_subheader()
    tot2 = ws.cell(row=rb, column=4, value=f"=SUM(D{r1+2}:D{rb-1})")
    tot2.number_format = FMT_INT; tot2.alignment = align_number(); tot2.font = font_subheader()
    for c in range(2, 8):
        ws.cell(row=rb, column=c).fill = fill_total()
        ws.cell(row=rb, column=c).border = border_total()

    # --- price tiers (live COUNTIF on Sheet 1) ---
    r2 = rb + 2
    ws.cell(row=r2, column=2, value="DISTRIBUSI HARGA — 502 SKU >= Rp 5 juta (formula COUNTIF hidup ke Sheet 1)").font = font_subheader()
    tiers = [
        ("> Rp 1 miliar", "'>1000000000'"),
        ("Rp 100 jt – 1 miliar", "'&gt;100000000'"),
    ]
    # careful: build formulas properly below instead of the placeholder above
    tier_rows = [
        ("> Rp 1.000.000.000", '">1000000000"'),
        ("Rp 500.000.000 – 1 miliar", '">500000000" - "<=1000000000"'),
        ("Rp 100.000.000 – 500 juta", '">100000000" - "<=500000000"'),
        ("Rp 50.000.000 – 100 juta", '">50000000" - "<=100000000"'),
        ("Rp 10.000.000 – 50 juta", '">10000000" - "<=50000000"'),
        ("Rp 5.000.000 – 10 juta", '">=5000000" - "<=10000000"'),
    ]
    ws.cell(row=r2 + 1, column=2, value="Rentang Harga").font = font_header()
    ws.cell(row=r2 + 1, column=2).fill = fill_header()
    ws.cell(row=r2 + 1, column=3, value="Jumlah SKU").font = font_header()
    ws.cell(row=r2 + 1, column=3).fill = fill_header()
    rt = r2 + 2
    rng = "'Kompresor 5jt ke Atas'!J5:J506"
    for label, cond in tier_rows:
        ws.cell(row=rt, column=2, value=label).font = font_body()
        if " - " in cond:
            lo, hi = cond.split(" - ")
            f = f'=COUNTIFS({rng},{lo},{rng},{hi})'
        else:
            f = f'=COUNTIF({rng},{cond})'
        c = ws.cell(row=rt, column=3, value=f)
        c.font = font_body(); c.number_format = FMT_INT; c.alignment = align_number()
        rt += 1
    c = ws.cell(row=rt, column=2, value="TOTAL"); c.font = font_subheader()
    c = ws.cell(row=rt, column=3, value=f"=SUM(C{r2+2}:C{rt-1})")
    c.font = font_subheader(); c.number_format = FMT_INT; c.alignment = align_number()
    for cc in (2, 3):
        ws.cell(row=rt, column=cc).fill = fill_total()

    # --- catatan penutup ---
    rn = rt + 2
    notes = [
        "CATATAN:",
        "1. Baris KUNING = kompresor yang gambarnya SUDAH di-upload ke repo GitHub (standar 3 foto/SKU).",
        "2. 529 SKU katalog lainnya masih memakai gambar placeholder generik (screw/rotary/scroll generik).",
        "3. 497 model kompresor punya foto spesifik di repo tetapi belum di-wire ke katalog (lihat sheet Galeri Belum Katalog).",
        "4. Harga = harga katalog situs (estimasi penjualan, belum termasuk diskon volume); konfirmasi via WhatsApp SENTRA SAGARA KLIMA.",
        "5. Kategori lain di situs (tidak termasuk list ini): AC Split 26, Refrigerant 13, Spare Part 28, Chiller/VRV 8, Mesin Pendingin 8, Pipa & Fitting 11, Oli 5, Aksesoris 17, Evaporator/Kondensor 5.",
    ]
    for i, t in enumerate(notes):
        cell = ws.cell(row=rn + i, column=2, value=t)
        cell.font = font_caption()
    ws.column_dimensions["B"].width = 26
    for col in "CDEFGHI":
        ws.column_dimensions[col].width = 16
    # wider name col for top table
    ws.column_dimensions["D"].width = 44

    # --- bar chart: 10 merek terbanyak ---
    from templates.base import create_bar_chart, setup_chart_titles, apply_chart_colors
    chart = create_bar_chart(chart_type="bar")
    data_ref_rows = r1 + 2  # first brand row
    from openpyxl.chart import Reference
    data = Reference(ws, min_col=3, min_row=r1 + 1, max_row=data_ref_rows + 9)
    cats = Reference(ws, min_col=2, min_row=data_ref_rows, max_row=data_ref_rows + 9)
    chart.add_data(data, titles_from_data=True)
    chart.set_categories(cats)
    setup_chart_titles(chart, title="10 Merek Kompresor Terbanyak (SKU)", x_title=None, y_title=None)
    apply_chart_colors(chart)
    chart.height = 9; chart.width = 16
    ws.add_chart(chart, f"K{r0}")


if __name__ == "__main__":
    main()
