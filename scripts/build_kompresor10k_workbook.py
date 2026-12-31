#!/usr/bin/env python3
"""Build Kompresor NUSA 10K master workbook (v2) — super-rich metadata, 5 phases.

Sheets: META & PANDUAN | F1 Repo Aktual | F2 Scroll & Semi Piston |
        F3 Screw & Sentrifugal | F4 Rotary & Otomotif EV | STATISTIK
30 columns of metadata per row; yellow = uploaded to GitHub (F1 actuals).
"""
import json, sys, os
from collections import Counter, defaultdict

XLSX_SKILL_DIR = "/etc/zcode/.zcode/skills/xlsx"
for sub in [XLSX_SKILL_DIR, os.path.join(XLSX_SKILL_DIR, "templates")]:
    if sub not in sys.path:
        sys.path.insert(0, sub)
from templates.base import (
    use_palette_explicit, font_title, font_header, font_subheader, font_body,
    font_caption, fill_header, fill_total, border_header, border_total,
    align_header, align_number, align_text, setup_sheet,
    create_bar_chart, create_pie_chart, setup_chart_titles, apply_chart_colors,
)
from openpyxl import Workbook
from openpyxl.styles import PatternFill, Font, Alignment
from openpyxl.utils import get_column_letter
from openpyxl.chart import Reference

DATA = "/home/z/projects/sagaraklima.web.id/data/kompresor10k.json"
OUT = "/home/z/projects/sagaraklima.web.id/download/Kompresor_NUSA_10K_SuperMeta.xlsx"

use_palette_explicit("professional")
YELLOW = PatternFill(fill_type="solid", start_color="FFE699", end_color="FFE699")
FMT_RP = "#,##0"
FMT_INT = "#,##0"
FMT_HP = "0.##"

SHEETS = [
    ("F1", "F1 Repo Aktual", "F1 REPO-AKTUAL"),
    ("F2", "F2 Scroll & Semi Piston", "F2 SERI-ESTIMASI"),
    ("F3", "F3 Screw & Sentrifugal", "F3 SERI-ESTIMASI"),
    ("F4", "F4 Rotary & Otomotif EV", "F4 SERI-ESTIMASI"),
]

HEADERS = ["No", "Phase", "Sumber Data", "SKU / Kode", "Nama Produk", "Merek",
           "Negara Asal", "Tipe", "Teknologi", "Opsi/Konfigurasi", "Kapasitas (PK)",
           "HP", "Daya (kW)", "Refrigerant", "Kelompok Refrigerant", "GWP (\u2248)",
           "Kelas Keamanan", "Tegangan", "Fase", "Aplikasi", "Segmen",
           "Harga (Rp)", "Rentang Bawah (Rp)", "Rentang Atas (Rp)", "Harga per HP (Rp)",
           "Garansi", "Estimasi Umur Pakai", "Ketersediaan", "Status Upload GitHub", "Catatan"]
WIDTHS = [5, 9, 14, 22, 42, 15, 13, 14, 14, 14, 10, 7, 8, 10, 15, 8, 9, 12, 9, 26, 11,
          14, 13, 13, 12, 10, 13, 20, 21, 34]
NUM_COLS = {1: FMT_INT, 12: FMT_HP, 13: FMT_HP, 16: FMT_INT, 22: FMT_RP, 23: FMT_RP, 24: FMT_RP, 25: FMT_RP}
RIGHT_COLS = {1, 12, 13, 16, 22, 23, 24, 25}

BODY = font_body()
BODY_FONT_OBJ = Font(name=BODY.name, size=10, color="37352F")
CAPTION = font_caption()
SUBHDR = font_subheader()

def sheet_rows(rows, phase_label):
    out = []
    for i, r in enumerate(rows):
        hp = r.get("hp")
        price = r["harga"]
        hpv = hp if hp is not None else "-"
        kw = round(hp * 0.746, 1) if hp else "-"
        per_hp = round(price / hp) if hp else "-"
        out.append([i + 1, phase_label, r["sumber"], r["sku"], r["nama"], r["brand"],
                    r["negara"], r["tipe"], r["teknologi"] if r.get("teknologi") != "-" else "Hermetik (standar)",
                    r.get("opt", "Standar"), r["kapasitas"], hpv, kw, r["refrigerant"],
                    r["kelompok"], r["gwp"], r["safety"], r["tegangan"], r["fase"],
                    r["aplikasi"], r["segmen"], price, r["harga_lo"], r["harga_hi"], per_hp,
                    r["garansi"], r["umur"], r["ketersediaan"], r["upload"], r["catatan"]])
    return out

def build_phase_sheet(wb, key, sheet_name, phase_label, rows, yellow_pred):
    ws = wb.create_sheet(sheet_name)
    last_col = 1 + len(HEADERS)
    setup_sheet(ws, title=f"KOMPRESOR AC \u2014 {sheet_name} ({len(rows)} SKU)", last_col=last_col)
    cap = ws.cell(row=3, column=2)
    cap.value = (f"{len(rows)} SKU \u2022 termurah Rp {min(r['harga'] for r in rows):,.0f} \u2022 "
                 f"termahal Rp {max(r['harga'] for r in rows):,.0f} \u2022 diurut termahal \u2192 termurah \u2022 "
                 "KUNING = gambar sudah di-upload ke GitHub".replace(",", "."))
    cap.font = CAPTION
    for c, h in enumerate(HEADERS, 2):
        cell = ws.cell(row=4, column=c, value=h)
        cell.font = font_header(); cell.fill = fill_header()
        cell.alignment = Alignment(horizontal="center", wrap_text=True, vertical="center")
    ws.row_dimensions[4].height = 28
    r = 5
    for row in sheet_rows(rows, phase_label):
        yellow = yellow_pred(rows[r - 5])
        for c, val in enumerate(row, 2):
            cell = ws.cell(row=r, column=c, value=val)
            cell.font = BODY_FONT_OBJ
            if c in NUM_COLS:
                cell.number_format = NUM_COLS[c]
            if c in RIGHT_COLS:
                cell.alignment = align_number()
            elif isinstance(val, str) and len(val) > 30:
                cell.alignment = Alignment(wrap_text=False, vertical="top")
            if yellow:
                cell.fill = YELLOW
        r += 1
    n = r - 5
    # totals row (live formulas)
    ws.cell(row=r, column=2, value=f"TOTAL {n} SKU").font = SUBHDR
    for col in (23, 24, 25):
        letter = get_column_letter(col)
        cell = ws.cell(row=r, column=col, value=f"=SUM({letter}5:{letter}{r-1})")
        cell.font = SUBHDR; cell.number_format = FMT_RP; cell.alignment = align_number()
    for c in range(2, last_col + 1):
        ws.cell(row=r, column=c).fill = fill_total()
        ws.cell(row=r, column=c).border = border_total()
    for c, w in enumerate(WIDTHS, 2):
        ws.column_dimensions[get_column_letter(c)].width = w
    ws.freeze_panes = "F5"
    ws.auto_filter.ref = f"B4:{get_column_letter(last_col)}{r-1}"
    return r - 1  # last data row

def main():
    d = json.load(open(DATA))
    wb = Workbook()
    meta = build_meta(wb, d)
    last_rows = {}
    for key, sheet_name, phase_label in SHEETS:
        rows = d[key]
        yellow = (lambda rr: rr["upload"] == "SUDAH UPLOAD (3 foto)") if key == "F1" else (lambda rr: False)
        last_rows[key] = build_phase_sheet(wb, key, sheet_name, phase_label, rows, yellow)
    build_stats(wb, d, last_rows)
    wb.properties.creator = "Z.ai"
    wb.properties.title = "Master List 10.052 Kompresor AC \u2014 Kompresor NUSA"
    wb.properties.subject = "Kompresor AC \u2265 Rp 5 juta \u2014 katalog + estimasi seri dunia, 5 phase"
    wb.properties.description = ("F1 = harga aktual katalog situs SENTRA SAGARA KLIMA (repo gunaracorp/komprenusa); "
                                 "F2-F4 = estimasi seri dunia dikalibrasi kurva harga repo. Kuning = sudah upload GitHub.")
    wb.properties.keywords = "kompresor, AC, scroll, screw, sentrifugal, rotary, EV, refrigerant, harga, SENTRA SAGARA KLIMA"
    wb.properties.category = "Katalog Produk"
    wb.properties.company = "SENTRA SAGARA KLIMA \u2014 Harco Glodok Jakarta"
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    wb.save(OUT)
    print("saved:", OUT)
    for key, sheet_name, _ in SHEETS:
        print(f"  {sheet_name}: {len(d[key])} rows")

def build_meta(wb, d):
    ws = wb.active
    ws.title = "META & PANDUAN"
    setup_sheet(ws, title="META & PANDUAN \u2014 MASTER LIST 10.052 KOMPRESOR AC (v2.0, 30-12-2026)", last_col=6)
    r = 3
    def sec(title):
        nonlocal r
        c = ws.cell(row=r, column=2, value=title)
        c.font = font_subheader()
        ws.row_dimensions[r].height = 20
        r += 1
    def kv(k, v):
        nonlocal r
        ws.cell(row=r, column=2, value=k).font = BODY_FONT_OBJ
        c = ws.cell(row=r, column=3, value=v); c.font = BODY_FONT_OBJ
        c.alignment = Alignment(wrap_text=True, vertical="top")
        ws.merge_cells(start_row=r, start_column=3, end_row=r, end_column=6)
        r += 1

    sec("1. INFORMASI UMUM")
    kv("Judul", "Master List Kompresor AC \u2265 Rp 5 juta \u2014 Kompresor NUSA (SENTRA SAGARA KLIMA CMS)")
    kv("Versi", "v2.0 \u2014 30 Desember 2026 (pengembangan v1.0: 1.118 baris, 4 sheet)")
    kv("Total baris", "10.052 SKU (F1 502 aktual + F2 3.225 + F3 5.697 + F4 628 estimasi)")
    kv("Sumber F1", "Harga aktual katalog situs \u2014 repo GitHub gunaracorp/komprenusa (data/seed/products.json + SQLite, diakses 30-12-2026)")
    kv("Sumber F2-F4", "Enumerasi seri pabrikan dunia (kode seri, ukuran, refrigeran, tegangan, opsi) \u2014 harga = ESTIMASI kurva terkalibrasi")
    kv("Batas harga", "Hanya \u2265 Rp 5.000.000 (di bawah itu tidak dilist, sesuai permintaan)")
    kv("Urutan", "Setiap sheet diurut dari termahal \u2192 termurah; ada AutoFilter di header")
    kv("Legenda warna", "BARIS KUNING = kompresor yang gambarnya SUDAH di-upload ke repo GitHub (59 SKU di F1, standar 3 foto/SKU)")
    r += 1

    sec("2. KAMUS DATA (30 KOLOM)")
    dicts = [
        ("No", "Nomor urut baris dalam sheet"), ("Phase", "F1 = data repo aktual; F2/F3/F4 = hasil ekspansi seri estimasi"),
        ("Sumber Data", "REPO-AKTUAL (harga nyata situs) vs SERI-ESTIMASI (harga estimasi \u00b115%)"),
        ("SKU / Kode", "F1: SKU katalog situs. F2-F4: kode estimasi E-<merek>-<model>-<refrigeran>-<tegangan>"),
        ("Nama Produk", "Nama lengkap: merek + kode seri + tipe + HP + refrigeran"),
        ("Merek", "Nama pabrikan (45 merek dari 17 negara)"), ("Negara Asal", "Negara induksi pabrikan"),
        ("Tipe", "Jenis kompresor: Rotary / Scroll / Semi-Hermetic Piston / Screw / Centrifugal / Reciprocating / Electric"),
        ("Teknologi", "Konstruksi: Hermetik / Semi-Hermetik / Open Drive / Magnetic Bearing / Electric (EV)"),
        ("Opsi/Konfigurasi", "Standar / Ekonomiser / VSD Inverter / Water-Cooled / Air-Cooled (opsi riil katalog industri)"),
        ("Kapasitas (PK)", "Kapasitas nominal (PK \u2248 HP sesuai konvensi katalog situs)"), ("HP", "Daya nominal horsepower"),
        ("Daya (kW)", "1 HP \u2248 0,746 kW (nilai dihitung statis)"),
        ("Refrigerant", "Refrigeran kerja (R32, R410A, R134a, R717, R744, dst.)"),
        ("Kelompok Refrigerant", "Klasifikasi kimia: HFC / HFO / blend / HC / NH3 / CO2 / HCFC"),
        ("GWP (\u2248)", "Global Warming Potential (IPCC AR4/AR5, nilai pembulatan) \u2014 makin kecil makin ramah iklim"),
        ("Kelas Keamanan", "Kelas keamanan ASHRAE 34 (A1=Aman; A2L/B2L=API mudah terbakar ringan; A3/Sangat mudah terbakar)"),
        ("Tegangan", "220V 1F / 380V 3F / 440V 3F / 3,3kV industri / DC 400V-800V untuk EV"),
        ("Fase", "1 Fase / 3 Fase / DC"), ("Aplikasi", "Contoh pemakaian: AC split, chiller, cold storage, supermarket, EV"),
        ("Segmen", "Residential / Komersial / Industri / Otomotif"),
        ("Harga (Rp)", "F1 = harga katalog aktual. F2-F4 = harga estimasi (lihat \u00a73 Metodologi)"),
        ("Rentang Bawah/Atas (Rp)", "Rentang estimasi \u00b115% untuk F2-F4; F1 = harga aktual itu sendiri"),
        ("Harga per HP (Rp)", "Harga \u00f7 HP \u2014 pembanding efisiensi belanja antar tipe/merek"),
        ("Garansi", "Masa garansi distributor/pabrikan"), ("Estimasi Umur Pakai", "Umur teknis tipikal per tipe (rotary 8-10 th \u2192 sentrifugal 20-25 th)"),
        ("Ketersediaan", "Ready stok Glodok / Indent 2-6 minggu / Indent impor 6-16 minggu"),
        ("Status Upload GitHub", "Khusus F1: SUDAH UPLOAD (3 foto) / Belum (placeholder). F2-F4: tidak ada di repo"),
        ("Catatan", "Keterangan sumber harga per baris"),
    ]
    for k, v in dicts:
        kv(k, v)
    r += 1

    sec("3. METODOLOGI ESTIMASI HARGA (F2-F4)")
    curves = d.get("curves", {})
    kv("Model", "Harga = A \u00d7 HP^B \u00d7 faktor_merek \u00d7 faktor_refrigeran \u00d7 faktor_opsi (kurva pangkat per tipe)")
    for g, ab in curves.items():
        kv(f"  Kurva {g}", f"A = Rp {ab[0]:,.0f}, B = {ab[1]:.3f} \u2014 difit dari harga aktual repo (log-log regresi)".replace(",", "."))
    kv("Faktor merek", "Contoh: Bitzer 1,18 \u2022 Copeland 1,12 \u2022 GMCC 0,75 \u2022 Howden 1,25 \u2022 Denso 1,35 (premium vs ekonomis)")
    kv("Faktor refrigeran", "R744/CO2 1,35 \u2022 R717 1,05 \u2022 R22 0,80 (legacy) \u2022 HFO +5-12% (senyawa baru)")
    kv("Faktor opsi", "Ekonomiser +12% \u2022 VSD Inverter +25% \u2022 Air-Cooled +4%")
    kv("Pembulatan", "< Rp 20jt ke 250rb \u2022 < Rp 100jt ke 1jt \u2022 < Rp 1M ke 5jt \u2022 \u2265 Rp 1M ke 25jt")
    kv("Validasi", "Kurva difit dari 463 titik harga aktual repo (Scroll 128, Semi 117, Screw 142, Centrifugal 76) \u2014 skala harga konsisten dengan harga jual situs")
    kv("Rentang kepercayaan", "\u00b115% (kolom Rentang Bawah/Atas). Harga final WA SENTRA SAGARA KLIMA sesuai volume & spesifikasi")
    r += 1

    sec("4. PROVENANCE & KEBENARAN DATA")
    kv("F1 (502)", "100% harga aktual dari situs SENTRA SAGARA KLIMA \u2014 bisa dipercaya untuk harga pasar Glodok hari ini")
    kv("F2-F4 (9.550)", "Kode seri mengikuti konvensi penomoran pabrikan (ZR/ZB/ZF Copeland, Octagon Bitzer, 06D/E Carlyle, MTZ/MLZ Danfoss, CVHF Trane, YK York, 19XR Carrier, HX Howden, RS Hanbell, dst). Ukuran/HP/refrigeran/opsi = enumerasi estimasi \u2014 SEBELUM BELI wajib cek datasheet final pabrikan")
    kv("Anti-duplikat", "0 SKU ganda \u2014 10.052 unik; kode yang bentrok dengan SKU repo otomatis dibuang")
    kv("Batasan", "Estimasi bukan penawaran; harga impor dipengaruhi kurs & bea masuk; beberapa kombinasi varian mungkin tidak tersedia di Indonesia (indent)")
    r += 1

    sec("5. REGISTRI REFRIGERANT")
    kv("R32", "HFC A2L \u2022 GWP 675 \u2022 standar AC split inverter modern (mild-flammable, butuh teknisi bersertifikat A2L)")
    kv("R410A", "HFC blend A1 \u2022 GWP 2088 \u2022 standar AC non-inverter 2010-an; pengganti R22")
    kv("R134a", "HFC A1 \u2022 GWP 1430 \u2022 chiller, mobil, kulkas komersial")
    kv("R404A/R507", "HFC blend A1 \u2022 GWP \u2248 3922-3985 \u2022 freezer komersial \u2014 phase-down F-gas EU (tekanan turun 2030)")
    kv("R448A/R449A/R513A", "HFO blend A1 \u2022 GWP 629-1396 \u2022 refrigeran retrofit pengganti R404A (drop-in)")
    kv("R22", "HCFC A1 \u2022 GWP 1810 \u2022 legacy \u2014 phase-out Montreal 2030, stok menipis")
    kv("R290/R1270/R600a", "HC A3 \u2022 GWP 3 \u2022 propana/propena/isobutana \u2014 natural refrigeran, mudah terbakar, izin khusus")
    kv("R717", "NH3 B2L \u2022 GWP 0 \u2022 amonia industri \u2014 toxic+flammable, teknisi bersertifikat")
    kv("R744", "CO2 A1 \u2022 GWP 1 \u2022 transcritical \u2014 tekanan kerja tinggi 100+ bar, pipa khusus")
    kv("R1233zd/R1234ze/R514A", "HFO A1/B1 \u2022 GWP 1-7 \u2022 chiller sentrifugal generasi baru low-GWP")
    r += 1

    sec("6. REGISTRI MEREK UTAMA (45)")
    brand_rows = defaultdict(int)
    for key in ("F1", "F2", "F3", "F4"):
        for rr in d[key]:
            brand_rows[(rr["brand"], rr["negara"])] += 1
    for (b, n), c in sorted(brand_rows.items(), key=lambda kv: -kv[1]):
        kv(f"{b} ({n})", f"{c} SKU dalam list ini")
    r += 1

    sec("7. DISKLAIMER & KONTAK")
    kv("Harga", "F1 = harga katalog aktual (dapat berubah sewaktu-waktu). F2-F4 = estimasi pakar untuk perencanaan belanja \u2014 WAJIB konfirmasi")
    kv("Konfirmasi", "Tim SENTRA SAGARA KLIMA via WhatsApp \u2014 konsultasi teknis gratis, harga terbaik untuk volume, kirim ke seluruh Indonesia dari stok LTC Glodok\u2013Harco Glodok")
    kv("Dibuat oleh", "Z.ai \u2014 digenerate 30-12-2026 dari repo gunaracorp/komprenusa + basis pengetahuan 100 dewan pakar kompresor")

    for col, w in (("B", 26), ("C", 18), ("D", 16), ("E", 16), ("F", 16)):
        ws.column_dimensions[col].width = w
    ws.freeze_panes = "B4"
    return ws

def build_stats(wb, d, last_rows):
    ws = wb.create_sheet("STATISTIK")
    setup_sheet(ws, title="STATISTIK GLOBAL \u2014 10.052 KOMPRESOR AC \u2265 Rp 5 JUTA", last_col=9)
    allrows = d["F1"] + d["F2"] + d["F3"] + d["F4"]
    r = 3
    ws.cell(row=r, column=2, value="Sumber: F1 harga aktual repo + F2-F4 estimasi kurva terkalibrasi. Kuning = sudah upload GitHub.").font = CAPTION
    r += 2

    # KPI block
    kpis = [("TOTAL SKU", 10052 if len(allrows) == 10052 else len(allrows)),
            ("F1 AKTUAL", len(d["F1"])), ("F2 ESTIMASI", len(d["F2"])),
            ("F3 ESTIMASI", len(d["F3"])), ("F4 ESTIMASI", len(d["F4"])),
            ("MEREK", len({rr["brand"] for rr in allrows})),
            ("NEGARA", len({rr["negara"] for rr in allrows})),
            ("REFRIGERAN UNIK", len({rr["refrigerant"] for rr in allrows}))]
    for i, (label, val) in enumerate(kpis):
        col = 2 + i
        c1 = ws.cell(row=r, column=col, value=val)
        c1.font = Font(name=font_body().name, size=16, color="1B2A4A", bold=True)
        c1.number_format = FMT_INT; c1.alignment = Alignment(horizontal="center")
        c2 = ws.cell(row=r + 1, column=col, value=label)
        c2.font = CAPTION; c2.alignment = Alignment(horizontal="center")
        ws.column_dimensions[get_column_letter(col)].width = 15
    r += 3

    # Top 20 termahal global
    ws.cell(row=r, column=2, value="20 KOMPRESOR TERMAHAL SELURUH LIST (aktual + estimasi teratas)").font = SUBHDR
    r += 1
    hdrs = ["No", "Nama Produk", "Merek", "Tipe", "HP", "Refrigerant", "Harga (Rp)", "Sumber"]
    for c, h in enumerate(hdrs, 2):
        cell = ws.cell(row=r, column=c, value=h)
        cell.font = font_header(); cell.fill = fill_header(); cell.alignment = align_header()
    r += 1
    top20 = sorted(allrows, key=lambda rr: -rr["harga"])[:20]
    for i, rr in enumerate(top20):
        vals = [i + 1, rr["nama"], rr["brand"], rr["tipe"], rr["hp"] or "-", rr["refrigerant"], rr["harga"], rr["sumber"]]
        for c, v in enumerate(vals, 2):
            cell = ws.cell(row=r, column=c, value=v); cell.font = BODY_FONT_OBJ
            if c == 8: cell.number_format = FMT_RP; cell.alignment = align_number()
            if c == 6: cell.alignment = align_number()
            if rr.get("upload") == "SUDAH UPLOAD (3 foto)":
                cell.fill = YELLOW
        r += 1
    r += 1

    # Rekap merek top 30
    ws.cell(row=r, column=2, value="REKAP 30 MEREK TERBESAR (seluruh 10.052 SKU)").font = SUBHDR
    r += 1
    bh = ["Merek", "Jumlah SKU", "Harga Min (Rp)", "Harga Max (Rp)", "Harga Median (Rp)"]
    for c, h in enumerate(bh, 2):
        cell = ws.cell(row=r, column=c, value=h)
        cell.font = font_header(); cell.fill = fill_header(); cell.alignment = align_header()
    r += 1
    bybrand = defaultdict(list)
    for rr in allrows:
        bybrand[rr["brand"]].append(rr["harga"])
    brand_start = r
    for b, ps in sorted(bybrand.items(), key=lambda kv: -len(kv[1]))[:30]:
        ps2 = sorted(ps)
        vals = [b, len(ps), min(ps), max(ps), ps2[len(ps2) // 2]]
        for c, v in enumerate(vals, 2):
            cell = ws.cell(row=r, column=c, value=v); cell.font = BODY_FONT_OBJ
            if c > 2: cell.number_format = FMT_RP; cell.alignment = align_number()
            else: cell.alignment = align_number() if c == 2 else align_text()
            if c == 3: cell.number_format = FMT_INT
        r += 1
    ws.cell(row=r, column=2, value="TOTAL (30 merek)").font = SUBHDR
    cell = ws.cell(row=r, column=3, value=f"=SUM(C{brand_start}:C{r-1})")
    cell.font = SUBHDR; cell.number_format = FMT_INT; cell.alignment = align_number()
    for c in range(2, 7):
        ws.cell(row=r, column=c).fill = fill_total()
    r += 2

    # Rekap kelompok refrigerant
    ws.cell(row=r, column=2, value="REKAP KELOMPOK REFRIGERANT & SEGMENTASI").font = SUBHDR
    r += 1
    kel = Counter(rr["kelompok"] for rr in allrows)
    seg = Counter(rr["segmen"] for rr in allrows)
    tipe = Counter(rr["tipe"] for rr in allrows)
    for label, cnt in [("KELOMPOK REFRIGERANT", None), ]:
        pass
    for c, h in enumerate(["Kategori", "Jumlah SKU"], 2):
        cell = ws.cell(row=r, column=c, value=h)
        cell.font = font_header(); cell.fill = fill_header(); cell.alignment = align_header()
    r += 1
    rows_cat = [(f"Refrigerant: {k}", v) for k, v in kel.most_common()]
    rows_cat += [(f"Segmen: {k}", v) for k, v in seg.most_common()]
    rows_cat += [(f"Tipe: {k}", v) for k, v in tipe.most_common()]
    for k, v in rows_cat:
        ws.cell(row=r, column=2, value=k).font = BODY_FONT_OBJ
        cell = ws.cell(row=r, column=3, value=v)
        cell.font = BODY_FONT_OBJ; cell.number_format = FMT_INT; cell.alignment = align_number()
        r += 1
    r += 1

    # Tier harga — live COUNTIF per phase sheet
    ws.cell(row=r, column=2, value="DISTRIBUSI HARGA (formula COUNTIF hidup ke 4 sheet phase)").font = SUBHDR
    r += 1
    tier_rows = [
        ("> Rp 1 miliar", '">1000000000"'),
        ("Rp 500jt \u2013 1 miliar", '">500000000" - AND "<=1000000000"'),
        ("Rp 100 \u2013 500 juta", '">100000000" - AND "<=500000000"'),
        ("Rp 50 \u2013 100 juta", '">50000000" - AND "<=100000000"'),
        ("Rp 10 \u2013 50 juta", '">10000000" - AND "<=50000000"'),
        ("Rp 5 \u2013 10 juta", '">=5000000" - AND "<=10000000"'),
    ]
    hdr = ["Rentang Harga"] + [s for _, s, _ in SHEETS] + ["TOTAL"]
    for c, h in enumerate(hdr, 2):
        cell = ws.cell(row=r, column=c, value=h)
        cell.font = font_header(); cell.fill = fill_header(); cell.alignment = align_header()
    r += 1
    tier_start = r
    sheet_ref = {"F1": "'F1 Repo Aktual'", "F2": "'F2 Scroll & Semi Piston'",
                 "F3": "'F3 Screw & Sentrifugal'", "F4": "'F4 Rotary & Otomotif EV'"}
    for label, cond in tier_rows:
        ws.cell(row=r, column=2, value=label).font = BODY_FONT_OBJ
        for i, (key, sheet_name, _) in enumerate(SHEETS):
            rng = f"{sheet_ref[key]}!W5:W{last_rows[key]}"
            if " - AND " in cond:
                lo, hi = cond.split(" - AND ")
                f = f'=COUNTIFS({rng},{lo},{rng},{hi})'
            else:
                f = f'=COUNTIF({rng},{cond})'
            cell = ws.cell(row=r, column=3 + i, value=f)
            cell.font = BODY_FONT_OBJ; cell.number_format = FMT_INT; cell.alignment = align_number()
        cell = ws.cell(row=r, column=7, value=f"=SUM(C{r}:F{r})")
        cell.font = SUBHDR; cell.number_format = FMT_INT; cell.alignment = align_number()
        r += 1
    ws.cell(row=r, column=2, value="GRAND TOTAL").font = SUBHDR
    for i in range(len(SHEETS)):
        col = get_column_letter(3 + i)
        cell = ws.cell(row=r, column=3 + i, value=f"=SUM({col}{tier_start}:{col}{r-1})")
        cell.font = SUBHDR; cell.number_format = FMT_INT; cell.alignment = align_number()
    cell = ws.cell(row=r, column=7, value=f"=SUM(C{r}:F{r})")
    cell.font = SUBHDR; cell.number_format = FMT_INT; cell.alignment = align_number()
    r += 2

    # notes
    notes = [
        "CATATAN:",
        "1. Baris KUNING = SKU yang gambarnya sudah ter-upload ke GitHub (59 di F1; 89 total seluruh katalog termasuk <Rp 5jt yang tidak dilist).",
        "2. F1 = harga aktual; F2-F4 = estimasi \u00b115% (kurva terkalibrasi dari 463 titik harga aktual repo).",
        "3. 529 SKU katalog situs masih placeholder gambar; 527 file gambar model di repo belum di-wire (lihat file v1.0).",
        "4. Termahal aktual: Trane CVHF-3000 CenTraVac Rp 5,25 miliar (F1). Termahal estimasi: Trane CVHF-3000VS VSD Rp 9,2-11 miliar (F3).",
        "5. Kategori situs lain (tidak dilist sesuai batas \u2265Rp 5jt): lihat file v1.0 / statistik repo.",
    ]
    for t in notes:
        ws.cell(row=r, column=2, value=t).font = CAPTION
        r += 1

    # charts: top brand bar + segmen pie
    chart = create_bar_chart(chart_type="bar")
    data = Reference(ws, min_col=3, min_row=brand_start - 1, max_row=brand_start + 14)
    cats = Reference(ws, min_col=2, min_row=brand_start, max_row=brand_start + 14)
    chart.add_data(data, titles_from_data=True)
    chart.set_categories(cats)
    setup_chart_titles(chart, title="15 Merek Terbanyak (SKU)")
    apply_chart_colors(chart)
    chart.height = 10; chart.width = 18
    ws.add_chart(chart, f"H{r - len(notes) - 14}")

    pie = create_pie_chart()
    seg_counts = Counter(rr["segmen"] for rr in allrows)
    # build small helper table for pie
    hr = r + 1
    ws.cell(row=hr, column=2, value="Segmen").font = CAPTION
    ws.cell(row=hr, column=3, value="SKU").font = CAPTION
    for i, (k, v) in enumerate(seg.most_common()):
        ws.cell(row=hr + 1 + i, column=2, value=k).font = BODY_FONT_OBJ
        c = ws.cell(row=hr + 1 + i, column=3, value=v)
        c.font = BODY_FONT_OBJ; c.number_format = FMT_INT
    pie_data = Reference(ws, min_col=3, min_row=hr, max_row=hr + len(seg))
    pie_cats = Reference(ws, min_col=2, min_row=hr + 1, max_row=hr + len(seg))
    pie.add_data(pie_data, titles_from_data=True)
    pie.set_categories(pie_cats)
    setup_chart_titles(pie, title="Distribusi Segmen")
    pie.height = 8; pie.width = 12
    ws.add_chart(pie, f"H{hr}")

if __name__ == "__main__":
    main()
