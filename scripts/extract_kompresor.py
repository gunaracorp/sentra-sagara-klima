#!/usr/bin/env python3
"""Extract compressor dataset from gunaracorp/komprenusa repo (seed + assets).

Outputs JSON to workspace data/ dir:
  - catalog compressors (618) with price/spec/upload status
  - orphan gallery images (529) not yet wired into catalog
"""
import json, os, re, sys

REPO = "/tmp/komprenusa"
OUT = "/home/z/projects/sagaraklima.web.id/data/kompresor_dataset.json"

def main():
    products = json.load(open(f"{REPO}/data/seed/products.json"))
    brands = json.load(open(f"{REPO}/data/seed/brands.json"))
    brand_map = {}
    for b in brands:
        nm = b.get("name")
        disp = nm.get("id") if isinstance(nm, dict) else nm
        brand_map[b.get("slug")] = disp or b.get("slug", "").title()

    komp = [p for p in products if p.get("category") == "kompresor"]

    def is_uploaded(p):
        imgs = [i for i in (p.get("images") or []) if i]
        return len(imgs) >= 3 and all("/kompresor/" in i for i in imgs)

    def pick(specs, keys, default="-"):
        for k in keys:
            v = specs.get(k)
            if v is not None and str(v).strip() not in ("", "\u2014", "-"):
                return str(v).strip()
        return default

    TIPE_KEYS = ("tipe", "Tipe", "type", "Type")
    KAP_KEYS = ("kapasitas", "Kapasitas", "capacity", "Capacity")
    REF_KEYS = ("refrigerant", "Refrigerant", "ref")
    TEG_KEYS = ("tegangan", "Tegangan", "voltage", "Voltage")
    WAR_KEYS = ("garansi", "Garansi", "warranty")

    cat_rows = []
    for p in komp:
        specs = p.get("specs") or {}
        tipe = pick(specs, TIPE_KEYS)
        if tipe != "-" and (tipe.isupper() or tipe.islower()):
            tipe = tipe.title()  # only normalize ALL-CAPS/all-lower; keep mixed case as-is
        kap = pick(specs, KAP_KEYS)
        if kap != "-":
            if kap.replace(".", "").isdigit():      # bare number => PK
                kap = f"{kap} PK"
        cat_rows.append({
            "sku": p["sku"],
            "name": p.get("name", {}).get("id") or p["sku"],
            "brand_slug": p.get("brand"),
            "brand": brand_map.get(p.get("brand"), (p.get("brand") or "").title()),
            "tipe": tipe,
            "kapasitas": kap,
            "refrigerant": pick(specs, REF_KEYS).upper() if pick(specs, REF_KEYS) != "-" else "-",
            "tegangan": pick(specs, TEG_KEYS),
            "price": p.get("price") or 0,
            "compare_at": p.get("compare_at") or 0,
            "stock": p.get("stock") or 0,
            "warranty": pick(specs, WAR_KEYS),
            "uploaded": is_uploaded(p),
            "images": [i for i in (p.get("images") or []) if i],
        })

    # --- orphan gallery files (in repo, not referenced by any product) ---
    referenced = set()
    for p in products:
        for i in (p.get("images") or []):
            if i:
                referenced.add(os.path.basename(i))
    folder = f"{REPO}/assets/img/products/kompresor"
    orphans = []
    for f in sorted(os.listdir(folder)):
        if f in referenced:
            continue
        stem = f.rsplit(".", 1)[0]
        m = re.match(r"^([a-z]+)-([a-z0-9][a-z0-9-]*?)-(\d+(?:-\d+)?)-hp-(r[a-z0-9]+)$", stem)
        if m:
            brand, model, hp, ref = m.groups()
            hp_val = hp.replace("-", ".")
            orphans.append({"brand": brand.title(), "model": model.upper(),
                            "hp": f"{hp_val} HP", "refrigerant": ref.upper(),
                            "file": f"/assets/img/products/kompresor/{f}", "parsed": True})
        else:
            orphans.append({"brand": "-", "model": stem, "hp": "-", "refrigerant": "-",
                            "file": f"/assets/img/products/kompresor/{f}", "parsed": False})

    # chiller/VRV for reference
    chiller = [{"sku": p["sku"], "name": p.get("name", {}).get("id"), "price": p.get("price")}
               for p in products if p.get("category") == "chiller-vrv-vrf"]

    data = {
        "total_kompresor": len(cat_rows),
        "catalog": cat_rows,
        "orphans": orphans,
        "chiller_vrf": chiller,
        "brand_count": len({r["brand_slug"] for r in cat_rows}),
    }
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    json.dump(data, open(OUT, "w"), ensure_ascii=False, indent=1)

    up = sum(1 for r in cat_rows if r["uploaded"])
    up5 = sum(1 for r in cat_rows if r["uploaded"] and r["price"] >= 5_000_000)
    over5 = sum(1 for r in cat_rows if r["price"] >= 5_000_000)
    parsed = sum(1 for o in orphans if o["parsed"])
    print(f"catalog={len(cat_rows)}  uploaded3foto={up}  uploaded>=5jt={up5}  >=5jt={over5}")
    print(f"orphan_files={len(orphans)}  parsed_model={parsed}")
    print("saved:", OUT)

if __name__ == "__main__":
    main()
