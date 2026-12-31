#!/usr/bin/env python3
"""Generate 10K master compressor dataset (phased) for Kompresor NUSA.

F1 = repo actual data (>=5jt) — real site prices
F2 = world scroll & semi-hermetic piston series (estimated, calibrated)
F3 = world screw, centrifugal & open-drive series (estimated)
F4 = large rotary & automotive/EV compressors (estimated)

Price estimation: power curve per compressor TYPE fitted on the repo's own
actual catalog (HP vs price), then brand/refrigerant/family factors.
"""
import json, math, os, re
from collections import defaultdict

REPO = "/tmp/komprenusa"
OUT = "/home/z/projects/sagaraklima.web.id/data/kompresor10k.json"
FLOOR = 5_000_000

# ---------------- registries ----------------
NEGARA = {
    "copeland": "Amerika Serikat", "bitzer": "Jerman", "danfoss": "Denmark",
    "carlyle": "Amerika Serikat", "tecumseh": "Prancis (grup)", "maneurop": "Prancis",
    "dorin": "Italia", "frascold": "Italia", "refcomp": "Italia", "hanbell": "Taiwan",
    "howden": "Inggris (Skotlandia)", "mycom": "Jepang (Mayekawa)", "kobelco": "Jepang",
    "gea-bock": "Jerman", "sabroe": "Denmark", "jehall": "Inggris", "vilter": "Amerika Serikat",
    "frick": "Amerika Serikat", "trane": "Amerika Serikat (Irlandia HQ)", "carrier": "Amerika Serikat",
    "york": "Amerika Serikat", "daikin": "Jepang", "panasonic": "Jepang",
    "mitsubishi": "Jepang", "hitachi": "Jepang", "toshiba": "Jepang", "lg": "Korea Selatan",
    "samsung": "Korea Selatan", "gmcc": "Tiongkok", "highly": "Tiongkok",
    "kulthorn": "Thailand", "denso": "Jepang", "sanden": "Jepang", "valeo": "Prancis",
    "calsonic": "Jepang", "hanon": "Korea Selatan", "aotecar": "Tiongkok",
    "embraco": "Brasil (Nidec)", "bristol": "Amerika Serikat", "mcquay": "Amerika Serikat (Daikin Applied)",
    "dunham-bush": "Malaysia/AS", "fusheng": "Taiwan", "gree": "Tiongkok", "midea": "Tiongkok",
    "sharp": "Jepang", "sanyo": "Jepang", "daikin-applied": "Amerika Serikat (Daikin Applied)",
    "danfoss-turbocor": "Kanada (Danfoss)", "rotary": "—", "fujitsu-general": "Jepang",
    "changhong": "Tiongkok", "donper": "Tiongkok",
}
BRAND_DISP = {
    "copeland": "Copeland (Emerson)", "bitzer": "Bitzer", "danfoss": "Danfoss",
    "carlyle": "Carlyle", "tecumseh": "Tecumseh", "maneurop": "Maneurop (Danfoss)",
    "dorin": "Dorin", "frascold": "Frascold", "refcomp": "RefComp", "hanbell": "Hanbell",
    "howden": "Howden", "mycom": "Mycom (Mayekawa)", "kobelco": "Kobelco",
    "gea-bock": "GEA Bock", "sabroe": "Sabroe (JCI)", "jehall": "J&E Hall", "vilter": "Vilter (Emerson)",
    "frick": "Frick (JCI)", "trane": "Trane", "carrier": "Carrier", "york": "York (JCI)",
    "daikin": "Daikin", "panasonic": "Panasonic", "mitsubishi": "Mitsubishi Electric",
    "hitachi": "Hitachi", "toshiba": "Toshiba", "lg": "LG", "samsung": "Samsung",
    "gmcc": "GMCC", "highly": "Highly", "kulthorn": "Kulthorn Kirby", "denso": "Denso",
    "sanden": "Sanden", "valeo": "Valeo", "calsonic": "Calsonic Kansei", "hanon": "Hanon Systems",
    "aotecar": "Aotecar", "embraco": "Embraco (Nidec)", "bristol": "Bristol",
    "mcquay": "McQuay (Daikin Applied)", "dunham-bush": "Dunham-Bush", "fusheng": "Fusheng",
    "gree": "Gree", "midea": "Midea", "sharp": "Sharp", "sanyo": "Sanyo",
    "daikin-applied": "Daikin Applied", "danfoss-turbocor": "Danfoss Turbocor",
}
BRAND_FACTOR = {
    "bitzer": 1.18, "copeland": 1.12, "danfoss": 1.08, "carlyle": 1.05, "tecumseh": 0.92,
    "embraco": 0.85, "bristol": 0.88, "dorin": 1.35, "frascold": 1.00, "gea-bock": 1.05,
    "hanbell": 0.95, "refcomp": 1.00, "howden": 1.25, "mycom": 1.20, "kobelco": 1.15,
    "sabroe": 1.20, "jehall": 1.15, "vilter": 1.18, "frick": 1.15, "mcquay": 1.10,
    "dunham-bush": 1.05, "fusheng": 0.90, "trane": 1.18, "carrier": 1.15, "york": 1.10,
    "daikin": 1.12, "panasonic": 1.05, "toshiba": 1.05, "hitachi": 1.05, "mitsubishi": 1.08,
    "lg": 1.00, "samsung": 1.00, "gmcc": 0.75, "highly": 0.78, "gree": 0.85, "midea": 0.85,
    "kulthorn": 0.80, "sharp": 0.85, "sanyo": 0.90, "denso": 1.35, "sanden": 1.30,
    "valeo": 1.25, "calsonic": 1.20, "hanon": 1.15, "aotecar": 0.85, "maneurop": 1.00,
    "daikin-applied": 1.15, "danfoss-turbocor": 1.60,
}
REF_META = {  # ref: (kelompok, GWP approx, kelas keamanan ASHRAE)
    "R32": ("HFC (A2L)", 675, "A2L"), "R410A": ("HFC blend", 2088, "A1"),
    "R134a": ("HFC", 1430, "A1"), "R404A": ("HFC blend", 3922, "A1"),
    "R448A": ("HFC/HFO blend", 1273, "A1"), "R449A": ("HFC/HFO blend", 1396, "A1"),
    "R452A": ("HFC blend", 2140, "A1"), "R454B": ("HFO blend", 466, "A2L"),
    "R513A": ("HFO blend", 629, "A1"), "R407C": ("HFC blend", 1774, "A1"),
    "R507": ("HFC blend", 3985, "A1"), "R22": ("HCFC", 1810, "A1"),
    "R290": ("HC (propana)", 3, "A3"), "R1270": ("HC (propena)", 2, "A3"),
    "R600a": ("HC (isobutana)", 3, "A3"), "R717": ("NH3 (amonia)", 0, "B2L"),
    "R744": ("CO2 (karbon dioksida)", 1, "A1"), "R1233zd": ("HFO", 1, "A1"),
    "R1234ze": ("HFO", 7, "A2L"), "R514A": ("HFO blend", 2, "B1"),
    "R1234yf": ("HFO", 4, "A2L"), "R123": ("HCFC", 77, "A1"),
}
REF_FACTOR = {
    "R717": 1.05, "R744": 1.35, "R290": 0.95, "R1270": 0.97, "R600a": 0.90,
    "R22": 0.80, "R404A": 1.05, "R448A": 1.02, "R452A": 1.03, "R513A": 1.08,
    "R1233zd": 1.10, "R1234ze": 1.10, "R514A": 1.12, "R1234yf": 1.05,
}
UMUR = {
    "Rotary": "8-10 tahun", "Scroll": "10-12 tahun", "Semi-Hermetic Piston": "12-15 tahun",
    "Reciprocating (Open Drive)": "15-20 tahun", "Screw": "20-25 tahun",
    "Centrifugal": "20-25 tahun", "Electric Scroll / EV": "8-12 tahun",
}
TYPE_GROUP = {  # sheet tipe -> price-curve group
    "Rotary": "Rotary", "Twin Rotary": "Rotary", "Inverter Rotary": "Rotary",
    "Scroll": "Scroll", "Semi-Hermetic Piston": "Semi",
    "Reciprocating (Open Drive)": "Piston", "Screw": "Screw",
    "Centrifugal": "Centrifugal", "Electric Scroll / EV": "Electric",
    "Electric Rotary / EV": "Electric",
}

def norm_ref(r):
    r = r.upper().replace(" ", "")
    for k in REF_META:
        if k.upper() == r:
            return k
    if r in ("R134", "R134A"): return "R134a"
    if r in ("R410"): return "R410A"
    if r in ("R1233ZD", "R1233ZD(E)"): return "R1233zd"
    if r in ("R1234ZE"): return "R1234ze"
    if r in ("R1234YF"): return "R1234yf"
    if r in ("R717"): return "R717"
    if r in ("R744", "CO2"): return "R744"
    if r in ("R404"): return "R404A"
    if r in ("R448"): return "R448A"
    if r in ("R452"): return "R452A"
    if r in ("R513"): return "R513A"
    if r in ("R514"): return "R514A"
    if r in ("R600A"): return "R600a"
    return None

def parse_hp(s):
    if not s or s in ("-", "—"):
        return None
    m = re.search(r"([\d.]+)\s*(PK|PK\s|HP)", str(s), re.I)
    if not m:
        m = re.search(r"^([\d.]+)$", str(s))
        if not m: return None
        return float(m.group(1))
    return float(m.group(1))

def group_of_tipe(tipe):
    t = (tipe or "").lower()
    if "centrifugal" in t or "centravac" in t: return "Centrifugal"
    if "screw" in t: return "Screw"
    if "rotary" in t: return "Rotary"
    if "scroll" in t: return "Scroll"
    if "semi" in t or "piston" in t or "reciprocating" in t: return "Semi"
    if "electric" in t: return "Electric"
    return None

def volt_options(hp, kind="ac"):
    if kind == "ev":
        return [("DC 400V", "DC"), ("DC 800V", "DC")]
    if hp <= 5:
        return [("220V", "1 Fase"), ("380V", "3 Fase")]
    if hp <= 30:
        return [("380V", "3 Fase")]
    if hp < 300:
        return [("380V", "3 Fase"), ("440V", "3 Fase")]
    return [("380V", "3 Fase"), ("440V", "3 Fase"), ("3.3 kV", "3 Fase")]

def volt_tag(volt, fase):
    if fase == "DC":
        return volt.replace(" ", "").replace("DC", "").replace("V", "") + "VDC"
    return volt.replace(" ", "") + ("-1F" if "1 Fase" in fase else "-3F")

def round_price(v):
    if v < 20e6: step = 250_000
    elif v < 100e6: step = 1_000_000
    elif v < 1e9: step = 5_000_000
    else: step = 25_000_000
    return int(round(v / step) * step)

# ---------------- load repo & fit price curves ----------------
def load_repo():
    prods = json.load(open(f"{REPO}/data/seed/products.json"))
    return [p for p in prods if p.get("category") == "kompresor"]

def fit_curves(repo):
    pts = defaultdict(list)
    for p in repo:
        hp = parse_hp((p.get("specs") or {}).get("kapasitas") or (p.get("specs") or {}).get("Kapasitas") or (p.get("specs") or {}).get("capacity"))
        if not hp or not p.get("price") or p["price"] < FLOOR:
            continue
        g = group_of_tipe(p.get("specs", {}).get("tipe") or p.get("specs", {}).get("Tipe") or p.get("specs", {}).get("type") or "")
        if g:
            pts[g].append((hp, p["price"]))
    curves = {}
    for g, pp in pts.items():
        if len(pp) >= 4:
            xs = [math.log(a) for a, b in pp]; ys = [math.log(b) for a, b in pp]
            n = len(pp); mx = sum(xs) / n; my = sum(ys) / n
            b = sum((x - mx) * (y - my) for x, y in zip(xs, ys)) / max(1e-9, sum((x - mx) ** 2 for x in xs))
            a = math.exp(my - b * mx)
            curves[g] = (a, b)
    fallback = {
        "Rotary": (2.8e6, 0.90), "Scroll": (2.2e6, 0.95), "Semi": (1.7e6, 1.00),
        "Piston": (1.5e6, 1.00), "Screw": (0.9e6, 1.05), "Centrifugal": (2.0e6, 1.00),
        "Electric": (3.2e6, 0.80),
    }
    for g, ab in fallback.items():
        curves.setdefault(g, ab)
    return curves, {g: len(v) for g, v in pts.items()}

# ---------------- F2/F3/F4 families ----------------
# family: (brand, fam_name, tipe, teknologi, refs, [(code, hp), ...], aplikasi, segmen, fam_factor, opts)
def sizes_range(prefix, suffix, hs, hp_round=1):
    return [(f"{prefix}{h:g}{suffix}", h) for h in hs]

def F2_FAMILIES():
    F = []
    O_STD = ["Standar"]
    A_AC = "AC komersial DX (cassette/ducting/packaging)"
    A_MT = "Cold storage & supermarket MT"
    A_LT = "Freezer & supermarket LT"
    F.append(("copeland", "ZR Scroll", "Scroll", "Hermetik", ["R410A"],
              [("ZR16K3", 3.5), ("ZR19K3", 4), ("ZR24K3", 5), ("ZR28K3", 6), ("ZR32K3", 6.5),
               ("ZR34K3", 7), ("ZR40K3", 8), ("ZR47K3", 9.5), ("ZR54K3", 11), ("ZR61K3", 12),
               ("ZR72K3", 14), ("ZR81K3", 16), ("ZR94K3", 19), ("ZR108K3", 22), ("ZR125K3", 25),
               ("ZR154K3", 30), ("ZR190K3", 38), ("ZR250K3", 50), ("ZR290K3", 58)], A_AC, "Komersial", 1.0))
    F.append(("copeland", "ZR Scroll Gen-5", "Scroll", "Hermetik", ["R410A"],
              [("ZR16K5", 3.5), ("ZR24K5", 5), ("ZR34K5", 7), ("ZR40K5", 8), ("ZR54K5", 11),
               ("ZR72K5", 14), ("ZR94K5", 19), ("ZR125K5", 25), ("ZR154K5", 30), ("ZR190K5", 38),
               ("ZR250K5", 50), ("ZR290K5", 58)], A_AC, "Komersial", 1.03))
    F.append(("copeland", "ZP Scroll", "Scroll", "Hermetik", ["R410A"],
              [("ZP31K5", 6), ("ZP38K5", 7.5), ("ZP44K5", 8.5), ("ZP50K5", 10), ("ZP57K5", 11),
               ("ZP61K5", 12), ("ZP66K5", 13), ("ZP76K5", 15), ("ZP84K5", 17), ("ZP95K5", 19),
               ("ZP105K5", 21), ("ZP137K5", 27), ("ZP154K5", 30), ("ZP171K5", 34), ("ZP205K5", 40),
               ("ZP240K5", 48)], "AC komersial kapasitas besar", "Komersial", 1.0))
    F.append(("copeland", "ZB Scroll", "Scroll", "Hermetik", ["R134a", "R404A", "R448A", "R290"],
              [("ZB07K5", 1.5), ("ZB09K5", 2), ("ZB11K5", 2.5), ("ZB15K5", 3.5), ("ZB21K5", 4.5),
               ("ZB26K5", 5.5), ("ZB29K5", 6.5), ("ZB33K5", 7.5), ("ZB45K5", 10), ("ZB58K5", 13),
               ("ZB66K5", 15), ("ZB76K5", 17), ("ZB92K5", 20), ("ZB114K5", 25), ("ZB127K5", 28),
               ("ZB145K5", 32), ("ZB170K5", 38), ("ZB200K5", 44), ("ZB230K5", 50), ("ZB260K5", 58)], A_MT, "Komersial", 1.0))
    F.append(("copeland", "ZF Scroll LT", "Scroll", "Hermetik", ["R404A", "R448A", "R452A"],
              [("ZF06K5", 1.5), ("ZF09K5", 2), ("ZF13K5", 3), ("ZF15K5", 3.5), ("ZF18K5", 4),
               ("ZF24K5", 5), ("ZF33K5", 7), ("ZF48K5", 10), ("ZF54K5", 11), ("ZF66K5", 14),
               ("ZF78K5", 17), ("ZF90K5", 20), ("ZF100K5", 22), ("ZF118K5", 26), ("ZF139K5", 30),
               ("ZF168K5", 37)], A_LT, "Komersial", 1.0))
    F.append(("copeland", "ZH Scroll HC", "Scroll", "Hermetik", ["R290"],
              [("ZH06", 1.5), ("ZH09", 2), ("ZH11", 2.5), ("ZH14", 3), ("ZH18", 4), ("ZH21", 4.7),
               ("ZH26", 5.8), ("ZH34", 7.5), ("ZH42", 9.5), ("ZH53", 12), ("ZH63", 14)], "Natural refrigeran HC", "Komersial", 1.0))
    F.append(("copeland", "3D Discus", "Semi-Hermetic Piston", "Semi-Hermetik", ["R404A", "R134a", "R448A", "R22"],
              [("3D-0500", 4), ("3D-0700", 6), ("3D-0900", 8), ("3D-1200", 10), ("3D-1500", 13),
               ("3D-2000", 17), ("3D-2500", 21), ("3D-3000", 26), ("3D-4000", 34), ("3D-5000", 43),
               ("3D-6000", 51)], A_MT, "Komersial", 1.0))
    F.append(("copeland", "06D Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R22", "R404A", "R134a"],
              sizes_range("06D-", "", [2, 3, 4, 5, 6, 7]), A_MT, "Komersial", 0.95))
    F.append(("copeland", "06E Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R22", "R404A", "R134a", "R410A"],
              sizes_range("06E-", "", [8, 10, 12, 14, 16, 18, 20, 25]), A_MT, "Komersial", 0.95))
    F.append(("copeland", "06CC Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R404A", "R448A"],
              sizes_range("06CC-", "", [8, 10, 13, 16, 20, 25, 30]), A_MT, "Komersial", 0.95))
    F.append(("copeland", "06ER Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A"],
              sizes_range("06ER-", "", [8, 10, 12]), A_MT, "Komersial", 0.95))
    F.append(("carlyle", "06D Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R22", "R134a"],
              sizes_range("06D-", "", [2, 3, 4, 5, 6, 7]), A_MT, "Komersial", 0.95))
    F.append(("carlyle", "06E Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R22", "R134a", "R410A"],
              sizes_range("06E-", "", [8, 10, 12, 14, 16, 18, 20, 25]), A_MT, "Komersial", 0.95))
    F.append(("carlyle", "06CC Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R404A", "R448A"],
              sizes_range("06CC-", "", [8, 10, 13, 16, 20, 25, 30]), A_MT, "Komersial", 0.95))
    F.append(("carlyle", "06ER Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A"],
              sizes_range("06ER-", "", [8, 10, 12]), A_MT, "Komersial", 0.95))
    F.append(("danfoss", "MLZ Scroll", "Scroll", "Hermetik", ["R134a", "R404A", "R290", "R513A"],
              [("MLZ021", 2), ("MLZ030", 3), ("MLZ038", 4), ("MLZ045", 4.5), ("MLZ052", 5.5),
               ("MLZ070", 7), ("MLZ095", 10), ("MLZ120", 12), ("MLZ145", 15), ("MLZ190", 20)], A_MT, "Komersial", 1.0))
    F.append(("danfoss", "MTZ Scroll", "Scroll", "Hermetik", ["R404A", "R452A", "R448A"],
              [("MTZ040", 4), ("MTZ064", 6), ("MTZ080", 8), ("MTZ096", 10), ("MTZ125", 12),
               ("MTZ144", 14), ("MTZ160", 16), ("MTZ200", 20), ("MTZ240", 24), ("MTZ300", 30)], A_MT, "Komersial", 1.0))
    F.append(("danfoss", "SH Scroll LT", "Scroll", "Hermetik", ["R404A", "R448A", "R452A"],
              [("SH080", 8), ("SH105", 10), ("SH140", 14), ("SH185", 18), ("SH240", 24), ("SH295", 30)], A_LT, "Komersial", 1.0))
    F.append(("danfoss", "SZ Scroll AC", "Scroll", "Hermetik", ["R410A", "R32"],
              [("SZ60", 6), ("SZ80", 8), ("SZ120", 12), ("SZ160", 16), ("SZ200", 20), ("SZ240", 24)], A_AC, "Komersial", 1.0))
    F.append(("danfoss", "FR Scroll R32", "Scroll", "Hermetik", ["R32", "R454B"],
              [("FR04", 4), ("FR06", 6), ("FR08", 8), ("FR10", 10), ("FR12", 12), ("FR16", 16)], A_AC, "Komersial", 1.0))
    F.append(("maneurop", "MT/NTZ Scroll", "Scroll", "Hermetik", ["R22", "R404A"],
              [("MT040", 4), ("MT064", 6), ("MT080", 8), ("MT100", 10), ("MT125", 12), ("MT160", 16),
               ("MTZ240", 24), ("NTZ080", 8), ("NTZ115", 11), ("NTZ155", 15)], A_MT, "Komersial", 0.97))
    F.append(("bitzer", "4P Octagon", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A", "R448A", "R290", "R1270"],
              [("4P-5.2", 3), ("4P-6.2", 3.5), ("4P-7.2", 4), ("4P-8.2", 4.5), ("4P-10", 5.5),
               ("4P-12", 6.5), ("4P-15", 8), ("4P-18", 10), ("4P-20", 11), ("4P-25", 13),
               ("4P-30", 16), ("4P-35", 19), ("4P-40", 22)], A_MT, "Komersial", 1.0))
    F.append(("bitzer", "4D Octagon", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A", "R448A", "R290", "R1270"],
              [("4D-4", 2.5), ("4D-5", 3), ("4D-6", 3.5), ("4D-7", 4), ("4D-8", 4.5), ("4D-10", 5.5),
               ("4D-12", 6.5), ("4D-15", 8), ("4D-18", 10), ("4D-20", 11), ("4D-25", 13),
               ("4D-30", 16), ("4D-35", 19), ("4D-40", 22)], A_MT, "Komersial", 1.0))
    F.append(("bitzer", "4N Octagon LT", "Semi-Hermetic Piston", "Semi-Hermetik", ["R404A", "R448A", "R290", "R1270"],
              [("4N-4", 2.5), ("4N-6", 3.5), ("4N-8", 4.5), ("4N-10", 5.5), ("4N-12", 6.5), ("4N-15", 8),
               ("4N-18", 10), ("4N-20", 11), ("4N-25", 13), ("4N-30", 16), ("4N-35", 19), ("4N-40", 22)], A_LT, "Komersial", 1.02))
    F.append(("bitzer", "6G Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A", "R448A", "R1270"],
              [("6G-25", 13), ("6G-30", 15), ("6G-40", 20), ("6G-50", 25), ("6G-63", 32),
               ("6G-80", 40), ("6G-100", 50), ("6G-130", 65)], A_MT, "Komersial", 1.0))
    F.append(("bitzer", "6H Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A", "R448A", "R1270"],
              [("6H-25", 13), ("6H-35", 18), ("6H-40", 21), ("6H-50", 26), ("6H-63", 33),
               ("6H-80", 42), ("6H-100", 52), ("6H-130", 68)], A_MT, "Komersial", 1.0))
    F.append(("bitzer", "6F NH3 Semi", "Semi-Hermetic Piston", "Semi-Hermetik", ["R717"],
              [("6F-25", 13), ("6F-40", 21), ("6F-50", 26), ("6F-63", 33), ("6F-80", 42), ("6F-100", 52)],
              "Cold storage amonia industri", "Industri", 1.05))
    F.append(("tecumseh", "FH Scroll", "Scroll", "Hermetik", ["R404A", "R134a", "R448A"],
              [("FH18", 2), ("FH22", 2.5), ("FH26", 3), ("FH31", 3.5), ("FH40", 4.5), ("FH45", 5),
               ("FH47", 5.2), ("FH55", 6), ("FH65", 7), ("FH85", 9), ("FH105", 11), ("FH135", 14),
               ("FH165", 17), ("FH195", 20), ("FH245", 25)], A_MT, "Komersial", 0.92))
    F.append(("tecumseh", "AG Piston", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R290"],
              sizes_range("AG", "", [2, 3, 4, 5, 6, 8, 10]), A_MT, "Komersial", 0.9))
    F.append(("tecumseh", "CA Piston", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A"],
              sizes_range("CA", "", [2, 3, 4, 5, 6, 8, 10]), A_MT, "Komersial", 0.9))
    F.append(("tecumseh", "FK Piston", "Semi-Hermetic Piston", "Semi-Hermetik", ["R404A", "R448A", "R452A"],
              sizes_range("FK", "", [4, 6, 8, 10, 12, 15, 20]), A_LT, "Komersial", 0.9))
    F.append(("bristol", "H2 Piston", "Semi-Hermetic Piston", "Semi-Hermetik", ["R22", "R410A"],
              sizes_range("H2", "", [5, 6, 8, 10, 12, 15, 20, 25, 30]), A_AC, "Komersial", 0.88))
    F.append(("dorin", "CD CO2", "Semi-Hermetic Piston", "Semi-Hermetik", ["R744"],
              [("CD200", 2), ("CD280", 3), ("CD360", 4), ("CD500", 5.5), ("CD700", 8), ("CD1000", 11),
               ("CD1400", 15), ("CD2000", 22), ("CD2800", 30), ("CD4000", 43), ("CD6000", 65)], "CO2 transcritical booster", "Komersial", 1.3))
    F.append(("dorin", "HT CO2 LT", "Semi-Hermetic Piston", "Semi-Hermetik", ["R744"],
              sizes_range("HT", "", [5, 8, 10, 15, 20, 30, 40, 55]), "CO2 transcritical LT", "Komersial", 1.3))
    F.append(("frascold", "S Scroll", "Scroll", "Hermetik", ["R404A", "R134a", "R448A"],
              sizes_range("S", "", [3, 4, 5, 6, 8, 10, 12, 15, 20, 25, 30, 40]), A_MT, "Komersial", 1.0))
    F.append(("frascold", "V Scroll AC", "Scroll", "Hermetik", ["R410A", "R32"],
              sizes_range("V", "", [3, 4, 5, 6, 8, 10, 12, 14, 16, 20]), A_AC, "Komersial", 1.0))
    F.append(("gea-bock", "HG Piston", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A", "R448A", "R290"],
              sizes_range("HG", "", [4, 5, 6, 8, 10, 12, 14, 16, 20, 24, 28, 32, 40, 50, 60]), A_MT, "Komersial", 1.0))
    F.append(("gea-bock", "HFK CO2", "Semi-Hermetic Piston", "Semi-Hermetik", ["R744"],
              sizes_range("HFK", "", [6, 8, 10, 15, 20, 30, 40, 55]), "CO2 transcritical", "Komersial", 1.25))
    F.append(("daikin", "J-Scroll", "Scroll", "Hermetik", ["R410A", "R32"],
              [("J1S580", 4), ("J1S670", 5), ("J1S800", 6), ("J2S800", 8), ("J2S1000", 10),
               ("J3S1200", 12), ("J3S1400", 14), ("J4S1600", 16), ("J4S2000", 20), ("J5S2500", 25),
               ("J5S3200", 32), ("J5S4000", 40), ("J5S5000", 50)], A_AC, "Komersial", 1.0))
    F.append(("panasonic", "PA2V/PH Scroll", "Scroll", "Hermetik", ["R32", "R410A"],
              [("PA2V108", 3), ("PA2V145", 4), ("PA2V185", 5), ("PA2V230", 6), ("PH90", 8),
               ("PH110", 10), ("PH140", 12), ("PH180", 15), ("PH240", 20), ("PH300", 25)], A_AC, "Komersial", 1.0))
    F.append(("toshiba", "MH/MK Scroll", "Scroll", "Hermetik", ["R410A", "R32"],
              [("MH55", 4), ("MH65", 5), ("MH85", 6), ("MH105", 8), ("MH135", 10), ("MH165", 12),
               ("MH205", 15), ("MH255", 20), ("DA240", 25), ("DA300", 30)], A_AC, "Komersial", 1.0))
    F.append(("hitachi", "SG/503BH Scroll", "Scroll", "Hermetik", ["R410A", "R32"],
              [("SG140", 4), ("SG170", 5), ("SG200", 6), ("SG250", 8), ("SG310", 10), ("SG380", 12),
               ("503BH221", 15), ("503BH265", 18), ("503BH330", 22), ("503BH420", 28)], A_AC, "Komersial", 0.98))
    F.append(("embraco", "VEH/VEM HC", "Semi-Hermetic Piston", "Semi-Hermetik", ["R290", "R134a"],
              sizes_range("VEM", "", [4, 5, 6, 8]), "Unit kondensor HC komersial", "Komersial", 0.85))
    F.append(("mitsubishi", "MHK Scroll", "Scroll", "Hermetik", ["R410A", "R32"],
              sizes_range("MHK", "", [4, 5, 6, 8, 10, 12, 14, 16, 20]), A_AC, "Komersial", 1.0))
    F.append(("fusheng", "SA Semi Piston", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A"],
              sizes_range("SA", "", [4, 6, 8, 10, 12, 15, 20, 25, 30, 40]), A_MT, "Komersial", 0.9))
    return F

def F3_FAMILIES():
    F = []
    A_CH_IND = "Chiller & cold storage industri"
    A_NH3 = "Cold storage amonia industri besar"
    O_SCREW = ["Standar", "Ekonomiser"]
    O_SCREW_VS = ["Standar", "Ekonomiser", "VSD Inverter"]
    O_COOL = ["Water-Cooled", "Air-Cooled"]
    def pairs(prefix, hs, suffix=""):
        return [(f"{prefix}{h:g}{suffix}", h) for h in hs]
    F.append(("bitzer", "HS Screw", "Screw", "Semi-Hermetik", ["R717", "R134a", "R1270"],
              pairs("HS.", [90, 100, 110, 125, 140, 160, 170, 185, 210, 230, 255, 280, 300, 350, 420, 450, 500, 560, 600, 710, 800]), A_NH3, "Industri", 1.0, O_SCREW_VS))
    F.append(("bitzer", "VKL/VKS CO2", "Screw", "Semi-Hermetik", ["R744"],
              pairs("VKL", [15, 20, 25, 30, 40, 55, 75, 100]) + pairs("VKS", [140, 180, 240]),
              "CO2 transcritical industri", "Industri", 1.25, O_SCREW))
    F.append(("hanbell", "RS Screw", "Screw", "Semi-Hermetik", ["R717", "R134a", "R448A"],
              pairs("RS-", [30, 35, 40, 45, 50, 60, 75, 90, 105, 110, 130, 145, 160, 200, 225, 250, 300, 350, 400, 450, 500]), A_NH3, "Industri", 0.95, O_SCREW_VS))
    F.append(("hanbell", "RC Semi Piston", "Semi-Hermetic Piston", "Semi-Hermetik", ["R134a", "R404A"],
              pairs("RC2-", [40, 50, 60, 80, 100, 120]), A_CH_IND, "Industri", 0.95))
    F.append(("refcomp", "SZ/SB Screw", "Screw", "Semi-Hermetik", ["R134a", "R717"],
              pairs("SZ", [60, 70, 80, 90, 100, 120, 150, 180, 200, 220, 260, 300, 360, 420, 500, 600]) +
              pairs("SB", [40, 55, 75, 95]), A_CH_IND, "Industri", 1.0, O_SCREW))
    F.append(("howden", "HX Screw", "Screw", "Open Drive", ["R717", "R1270", "R134a"],
              pairs("HX-", [100, 110, 125, 140, 160, 180, 200, 225, 250, 315, 400, 500, 630, 800, 1000, 1250, 1600, 2000]), A_NH3, "Industri", 1.15, O_SCREW_VS))
    F.append(("mycom", "VLD Screw", "Screw", "Open Drive", ["R717", "R134a"],
              pairs("V-", [75, 88, 100, 110, 125, 140, 160, 180, 200, 225, 250, 320, 400, 500]), A_NH3, "Industri", 1.05, O_SCREW_VS))
    F.append(("kobelco", "SS Screw", "Screw", "Open Drive", ["R717", "R134a"],
              pairs("SS", [50, 58, 65, 80, 90, 100, 130, 160, 200, 250, 300]), A_NH3, "Industri", 1.0, O_SCREW))
    F.append(("sabroe", "HSN/HS Screw", "Screw", "Open Drive", ["R717", "R134a", "R1270"],
              pairs("HSN-", [100, 110, 130, 145, 160, 180, 200, 225, 250, 320, 400, 500, 630, 800]), A_NH3, "Industri", 1.05, O_SCREW_VS))
    F.append(("jehall", "HSU Screw", "Screw", "Open Drive", ["R717", "R134a"],
              pairs("HSU-", [50, 58, 65, 75, 80, 92, 100, 130, 145, 160, 200, 250, 315, 400, 500]), A_NH3, "Industri", 1.0, O_SCREW))
    F.append(("vilter", "VSS Single Screw", "Screw", "Open Drive", ["R717", "R134a"],
              pairs("VSS-", [100, 110, 125, 145, 160, 180, 200, 250, 315, 400, 500, 630, 800]), A_NH3, "Industri", 1.05, O_SCREW_VS))
    F.append(("frick", "RWB Screw", "Screw", "Open Drive", ["R717", "R134a"],
              pairs("RWB-", [60, 70, 80, 90, 100, 110, 125, 145, 160, 200, 225, 250, 315, 400, 500, 630, 800]), A_NH3, "Industri", 1.0, O_SCREW))
    F.append(("mcquay", "MSG Screw", "Screw", "Semi-Hermetik", ["R134a", "R717"],
              pairs("MSG-", [70, 80, 90, 100, 110, 130, 145, 160, 200, 225, 250, 300, 340, 380, 450]), A_CH_IND, "Industri", 1.0, O_SCREW))
    F.append(("dunham-bush", "Screw Industrial", "Screw", "Semi-Hermetik", ["R717", "R134a"],
              pairs("DBS-", [60, 70, 80, 100, 115, 130, 160, 180, 200, 250, 300, 400, 500]), A_CH_IND, "Industri", 0.98, O_SCREW))
    F.append(("fusheng", "SA Screw", "Screw", "Semi-Hermetik", ["R134a", "R717"],
              pairs("SA-", [30, 35, 40, 45, 50, 65, 80, 100, 130, 160, 200, 250]), A_CH_IND, "Industri", 0.9, O_SCREW))
    # centrifugal
    A_CENT = "Chiller sentrifugal gedung/mall"
    F.append(("trane", "CVHF CenTraVac", "Centrifugal", "Open Drive (VFD)", ["R1233zd", "R514A", "R134a"],
              pairs("CVHF-", [500, 600, 700, 800, 900, 1000, 1200, 1500, 1800, 2000, 2200, 2500, 3000]), A_CENT, "Industri", 1.0, O_COOL))
    F.append(("trane", "CVHE Legacy", "Centrifugal", "Open Drive", ["R123", "R134a"],
              pairs("CVHE-", [300, 400, 500, 600, 800, 1000, 1250, 1500]), A_CENT, "Industri", 0.9, O_COOL))
    F.append(("carrier", "19XR Sentrifugal", "Centrifugal", "Open Drive (VFD)", ["R134a", "R1233zd"],
              pairs("19XR-", [400, 500, 600, 800, 1000, 1200, 1500, 1800, 2000, 2200, 2500, 3000]), A_CENT, "Industri", 1.0, O_COOL))
    F.append(("carrier", "19XRT Low-GWP", "Centrifugal", "Open Drive (VFD)", ["R1233zd", "R514A"],
              pairs("19XRT-", [500, 800, 1000, 1300, 1500, 1800, 2200, 2500]), A_CENT, "Industri", 1.05, O_COOL))
    F.append(("york", "YK Sentrifugal", "Centrifugal", "Open Drive (VFD)", ["R134a", "R1234ze"],
              pairs("YK-", [400, 500, 600, 700, 800, 900, 1000, 1200, 1400, 1600, 1800, 2000, 2200, 2500, 3000]), A_CENT, "Industri", 1.0, O_COOL))
    F.append(("york", "YT Legacy", "Centrifugal", "Open Drive", ["R123", "R134a"],
              pairs("YT-", [300, 400, 500, 700, 900, 1100, 1400, 1800]), A_CENT, "Industri", 0.9, O_COOL))
    F.append(("daikin-applied", "WME Magnetik", "Centrifugal", "Magnetic Bearing", ["R134a", "R1233zd"],
              pairs("WME-", [200, 300, 400, 600, 800, 1000, 1200, 1500, 2000, 2500]), A_CENT, "Industri", 1.0, O_COOL))
    F.append(("danfoss-turbocor", "TTS Oil-Free", "Centrifugal", "Magnetic Bearing", ["R134a", "R1234ze"],
              pairs("TTS", [40, 50, 60, 70, 80, 100, 120, 160]) + pairs("TTM", [40, 60, 80, 100]),
              "Chiller oil-free modular", "Komersial", 1.5, O_COOL))
    # open drive recip
    F.append(("carlyle", "5H Open Drive", "Reciprocating (Open Drive)", "Open Drive", ["R717", "R134a"],
              pairs("5H", [40, 50, 60, 70, 80, 100, 120, 140, 160, 180, 200, 220]), A_NH3, "Industri", 1.0))
    F.append(("carlyle", "5F Open Drive", "Reciprocating (Open Drive)", "Open Drive", ["R717", "R22"],
              pairs("5F", [25, 30, 40, 50, 60, 80, 100]), A_NH3, "Industri", 0.95))
    F.append(("mycom", "20L/40L Open", "Reciprocating (Open Drive)", "Open Drive", ["R717", "R134a"],
              pairs("L-", [40, 60, 80, 100, 130, 160]), A_NH3, "Industri", 1.05))
    F.append(("bitzer", "4V/4T Open", "Reciprocating (Open Drive)", "Open Drive", ["R717", "R1270"],
              pairs("4V-", [7, 10, 12, 15, 18, 20, 25, 30]) + pairs("4T-", [8, 12, 16, 22, 28, 35]), A_NH3, "Industri", 1.0))
    return F

def F4_FAMILIES():
    F = []
    A_RES = "AC split & VRF residential"
    def rot(brand, fam, refs, hps, tipe="Rotary"):
        F.append((brand, fam, tipe, "Hermetik", refs, pairs(f"{fam}", hps), A_RES, "Residential", 1.0))
    def pairs(p, hs):
        return [(f"{p}{int(h*10):03d}", h) for h in hs]
    rot("daikin", "JT", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5, 5.5, 6])
    rot("panasonic", "2P", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("lg", "QP", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("samsung", "2V", ["R32"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("mitsubishi", "KNB", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5, 5.5, 6])
    rot("toshiba", "PH", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("hitachi", "503FH", ["R32"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("gree", "QX", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("midea", "MDR", ["R32"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("gmcc", "PH", ["R32", "R290", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5, 5.5, 6])
    rot("highly", "QXR", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5, 5.5, 6])
    rot("kulthorn", "KX", ["R32", "R410A"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("sanyo", "C", ["R410A"], [2.5, 3, 3.5, 4, 4.5])
    rot("sharp", "RD", ["R32"], [2.5, 3, 3.5, 4, 4.5, 5])
    rot("aotecar", "RPA", ["R32", "R410A"], [2.5, 3, 3.5, 4, 5])
    # automotive / EV
    A_EV = "AC mobil listrik & hibrida"
    A_CAR = "AC mobil & bus"
    F.append(("denso", "ES Electric", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("ES", [3, 4, 5, 6, 8, 10, 12]), A_EV, "Otomotif", 1.3))
    F.append(("denso", "7SAS Hybrid", "Electric Scroll / EV", "Electric (Hybrid)", ["R134a", "R1234yf"],
              pairs("7SAS", [4, 5, 6, 8, 10, 12]), A_EV, "Otomotif", 1.3))
    F.append(("denso", "6SAS Hybrid", "Electric Scroll / EV", "Electric (Hybrid)", ["R134a", "R1234yf"],
              pairs("6SAS", [3, 4, 5, 6, 8, 10]), A_EV, "Otomotif", 1.3))
    F.append(("sanden", "SHS Electric", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("SHS", [4, 6, 8, 10, 15, 20, 25, 30]), A_EV, "Otomotif", 1.25))
    F.append(("sanden", "PXE Bus EV", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("PXE", [10, 15, 20, 25, 32, 43]), "AC bus listrik", "Otomotif", 1.35))
    F.append(("sanden", "TRS Hybrid", "Electric Scroll / EV", "Electric (Hybrid)", ["R134a", "R1234yf"],
              pairs("TRS", [4, 6, 8, 10, 12, 15]), A_EV, "Otomotif", 1.25))
    F.append(("valeo", "TM Electric", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("TM", [3, 4, 5, 6, 8, 10, 12]), A_EV, "Otomotif", 1.2))
    F.append(("valeo", "HS Electric", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("HS", [3, 4, 5, 6, 8, 10]), A_EV, "Otomotif", 1.2))
    F.append(("hanon", "HNS Electric", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("HNS", [3, 4, 5, 6, 8, 10, 12]), A_EV, "Otomotif", 1.1))
    F.append(("aotecar", "EAC Electric", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("EAC", [5, 8, 10, 15, 20, 25]), A_EV, "Otomotif", 0.9))
    F.append(("calsonic", "CWK Electric", "Electric Scroll / EV", "Electric (EV)", ["R134a", "R1234yf"],
              pairs("CWK", [3, 4, 5, 6, 8, 10, 12]), A_EV, "Otomotif", 1.15))
    F.append(("denso", "7H Bus", "Semi-Hermetic Piston", "Semi-Hermetik (Bus)", ["R134a", "R407C"],
              pairs("7H", [10, 13, 16, 20, 25, 30, 40]), "AC bus & medium duty", "Otomotif", 1.2))
    return F

# ---------------- row builders ----------------
def repo_rows(repo):
    rows = []
    for p in repo:
        if not p.get("price") or p["price"] < FLOOR:
            continue
        sp = p.get("specs") or {}
        def pick(*ks):
            for k in ks:
                v = sp.get(k)
                if v is not None and str(v).strip() not in ("", "—", "-"):
                    return str(v).strip()
            return None
        tipe = pick("tipe", "Tipe", "type") or "-"
        kap = pick("kapasitas", "Kapasitas", "capacity") or "-"
        hp = parse_hp(kap)
        ref_raw = pick("refrigerant", "Refrigerant", "ref") or "-"
        ref = norm_ref(ref_raw) or (ref_raw.upper() if ref_raw != "-" else "-")
        ref = ref if ref != "-" else "-"
        grp = REF_META.get(ref)
        imgs = [i for i in (p.get("images") or []) if i]
        uploaded = len(imgs) >= 3 and all("/kompresor/" in i for i in imgs)
        brand_slug = p.get("brand")
        brand = BRAND_DISP.get(brand_slug, (brand_slug or "").replace("-", " ").title())
        rows.append({
            "phase": "F1", "sumber": "REPO-AKTUAL", "sku": p["sku"],
            "nama": p.get("name", {}).get("id") or p["sku"], "brand_slug": brand_slug,
            "brand": brand, "negara": NEGARA.get(brand_slug, "—"),
            "tipe": tipe, "teknologi": "-", "kapasitas": kap, "hp": hp,
            "refrigerant": ref, "kelompok": grp[0] if grp else "—",
            "gwp": grp[1] if grp else "—", "safety": grp[2] if grp else "—",
            "tegangan": pick("tegangan", "Tegangan", "voltage") or "-",
            "fase": pick("Fase") or "-", "aplikasi": pick("Aplikasi") or "Kompresor AC",
            "segmen": "Otomotif" if brand_slug in ("denso", "sanden", "valeo", "calsonic", "hanon", "aotecar", "rotary") else
                      ("Industri" if hp and hp >= 100 else "Komersial"),
            "harga": p["price"], "harga_lo": p["price"], "harga_hi": p["price"],
            "garansi": pick("garansi", "Garansi") or "1 Tahun",
            "umur": UMUR.get(TYPE_GROUP.get(tipe, "") if tipe in TYPE_GROUP else
                             ("Rotary" if "rotary" in tipe.lower() else
                              "Screw" if "screw" in tipe.lower() else
                              "Centrifugal" if "centrifugal" in tipe.lower() else
                              "Reciprocating (Open Drive)" if "reciprocating" in tipe.lower() or "open" in tipe.lower() else
                              "Semi-Hermetic Piston" if "semi" in tipe.lower() or "piston" in tipe.lower() else
                              "Scroll" if "scroll" in tipe.lower() else "-"), "-"),
            "ketersediaan": f"Ready stok Glodok ({p.get('stock') or 0})" if (p.get("stock") or 0) > 0 else "Indent",
            "upload": "SUDAH UPLOAD (3 foto)" if uploaded else "Belum (placeholder)",
            "catatan": "Harga aktual katalog situs SENTRA SAGARA KLIMA",
        })
    return rows

def gen_rows(families, phase, curves):
    rows = []
    for fam in families:
        if len(fam) == 10:
            brand, fam_name, tipe, tekn, refs, pairs_, aplikasi, segmen, fam_factor, opts = fam
        else:
            brand, fam_name, tipe, tekn, refs, pairs_, aplikasi, segmen, fam_factor = fam
            opts = ["Standar"]
        grp = TYPE_GROUP.get(tipe, "Semi")
        a, b = curves.get(grp, (2.0e6, 1.0))
        bf = BRAND_FACTOR.get(brand, 1.0)
        for code, hp in pairs_:
            for ref in refs:
                rf = REF_FACTOR.get(ref, 1.0)
                for opt in opts:
                    opt_factor = {"Standar": 1.0, "Ekonomiser": 1.12, "VSD Inverter": 1.25,
                                  "Water-Cooled": 1.0, "Air-Cooled": 1.04}.get(opt, 1.0)
                    opt_tag = {"Standar": "", "Ekonomiser": "E", "VSD Inverter": "VS",
                               "Water-Cooled": "W", "Air-Cooled": "A"}.get(opt, "")
                    base = a * (hp ** b) * bf * rf * fam_factor * opt_factor
                    price = round_price(max(base, 5.05e6))
                    if price < FLOOR:
                        continue
                    kind = "ev" if "Electric" in tekn else "ac"
                    for volt, fase in volt_options(hp, kind):
                        nm_ref = ref
                        grp_meta = REF_META.get(nm_ref, ("—", "—", "—"))
                        kw = round(hp * 0.746, 1)
                        avail = ("Ready/Indent — tanya WA" if hp <= 40 else
                                 "Indent 2-6 minggu" if hp <= 150 else "Indent 6-16 minggu (impor)")
                        umur = UMUR.get(grp, "10-15 tahun")
                        code_opt = f"{code}{opt_tag}" if opt_tag else code
                        nama = f"{BRAND_DISP.get(brand, brand)} {code_opt} {fam_name.split(' ')[0]} {hp:g}HP {nm_ref}"
                        sku = f"E-{brand[:3].upper()}-{code_opt}-{nm_ref}-{volt_tag(volt, fase)}"
                        rows.append({
                            "phase": phase, "sumber": "SERI-ESTIMASI", "sku": sku,
                            "nama": nama, "brand_slug": brand, "brand": BRAND_DISP.get(brand, brand),
                            "negara": NEGARA.get(brand, "—"), "tipe": tipe, "teknologi": tekn,
                            "kapasitas": f"{hp:g} PK", "hp": hp, "refrigerant": nm_ref,
                            "kelompok": grp_meta[0], "gwp": grp_meta[1], "safety": grp_meta[2],
                            "tegangan": volt, "fase": fase, "aplikasi": aplikasi, "segmen": segmen,
                            "harga": price, "harga_lo": round_price(price * 0.85), "harga_hi": round_price(price * 1.15),
                            "garansi": "1 Tahun" if hp <= 40 else "2 Tahun",
                            "umur": umur, "ketersediaan": avail, "upload": "Tidak ada di repo",
                            "catatan": "Estimasi kurva harga SENTRA SAGARA KLIMA ±15% — verifikasi datasheet",
                            "opt": opt,
                        })
    return rows

def main():
    repo = load_repo()
    curves, fitinfo = fit_curves(repo)
    print("Kurva harga per tipe (A, B):", {k: (round(v[0]), round(v[1], 3)) for k, v in curves.items()})
    print("Titik kalibrasi repo:", fitinfo)

    f1 = repo_rows(repo)
    f2 = gen_rows(F2_FAMILIES(), "F2", curves)
    f3 = gen_rows(F3_FAMILIES(), "F3", curves)
    f4 = gen_rows(F4_FAMILIES(), "F4", curves)

    # dedup generated vs repo model codes (normalized)
    repo_tokens = set()
    for p in repo:
        for s in (p["sku"], p.get("name", {}).get("id") or ""):
            repo_tokens.add(re.sub(r"[^A-Z0-9]", "", s.upper()))
    def code_token(row):
        m = re.match(r"^E-[A-Z]{3}-(.+?)-R", row["sku"])
        return re.sub(r"[^A-Z0-9]", "", m.group(1)) if m else ""
    before = len(f2) + len(f3) + len(f4)
    f2 = [r for r in f2 if code_token(r) not in repo_tokens]
    f3 = [r for r in f3 if code_token(r) not in repo_tokens]
    f4 = [r for r in f4 if code_token(r) not in repo_tokens]
    after = len(f2) + len(f3) + len(f4)
    print(f"dedup: {before - after} baris dibuang (duplikat kode repo)")

    # top-up variant expansion if short of 10k (retrofit refrigerant rounds)
    total = len(f1) + len(f2) + len(f3) + len(f4)
    print(f"F1={len(f1)} F2={len(f2)} F3={len(f3)} F4={len(f4)} total={total}")
    if total < 9_950:
        need = 10_000 - total + 50
        f2_fams, f3_fams = F2_FAMILIES(), F3_FAMILIES()
        f2x, f3x = [], []
        for round_refs in (("R448A", "R513A", "R452A"), ("R449A", "R407C", "R507")):
            for fams, target in ((f2_fams, f2x), (f3_fams, f3x)):
                for fam in fams:
                    if len(fam) == 10:
                        brand, fam_name, tipe, tekn, refs, pairs_, aplikasi, segmen, ff, opts = fam
                    else:
                        brand, fam_name, tipe, tekn, refs, pairs_, aplikasi, segmen, ff = fam
                    add_refs = [r for r in round_refs if r not in refs][:2]
                    if not add_refs:
                        continue
                    sub = gen_rows([(brand, fam_name, tipe, tekn, add_refs, pairs_, aplikasi, segmen, ff)], "X", curves)
                    target.extend(sub)
                    if len(f2x) + len(f3x) >= need:
                        break
                if len(f2x) + len(f3x) >= need:
                    break
            if len(f2x) + len(f3x) >= need:
                break
        print(f"top-up tambahan: F2 +{len(f2x)}  F3 +{len(f3x)} (varian refrigeran retrofit)")
        f2 += f2x; f3 += f3x
        total = len(f1) + len(f2) + len(f3) + len(f4)
        print(f"setelah top-up total={total}")

    for rows in (f1, f2, f3, f4):
        rows.sort(key=lambda r: -r["harga"])

    data = {"curves": {k: [v[0], v[1]] for k, v in curves.items()},
            "fitinfo": fitinfo, "F1": f1, "F2": f2, "F3": f3, "F4": f4}
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    json.dump(data, open(OUT, "w"), ensure_ascii=False)
    print("saved:", OUT)
    print(f"FINAL: F1={len(f1)} F2={len(f2)} F3={len(f3)} F4={len(f4)} TOTAL={total}")
    mx = max(f1 + f2 + f3 + f4, key=lambda r: r["harga"])
    print("Termahal:", mx["brand"], mx["nama"], f"Rp {mx['harga']:,}")

if __name__ == "__main__":
    main()
