"""
BLESSING price list (.xls) -> CSV per kategori prioritas RigCraft.
Jalankan sekali saat file Excel baru datang:
    python scripts/xls_to_csv.py "C:/path/ke/file.xls"

Output: database/seeders/data/distributor_*.csv (dikomit ke repo).
Kolom CSV: code,barcode,name,price,unit,sheet
Hanya 8 kategori prioritas (CPU/mobo/RAM/SSD/GPU/PSU/Casing/Cooling).
"""
import csv
import os
import sys

import xlrd

# sheet excel -> (nama file csv, kategori DB, tipe)
SHEET_MAP = {
    '10A PROCESSOR INTEL BOX': ('cpu_intel.csv', 'CPU', 'Intel'),
    '10B PROCESSOR INTEL TRAY': ('cpu_intel.csv', 'CPU', 'Intel'),
    '10C PROCESSOR AMD BOX': ('cpu_amd.csv', 'CPU', 'AMD'),
    '10D PROCESSOR AMD TRAY': ('cpu_amd.csv', 'CPU', 'AMD'),
    '11A MOTHERBOARD INTEL': ('mobo_intel.csv', 'Motherboard', 'Intel'),
    '11B MOTHERBOARD AMD': ('mobo_amd.csv', 'Motherboard', 'AMD'),
    '13 SSD INTERNAL': ('ssd.csv', 'SSD', ''),
    '14 RAM LONGDIMM': ('ram.csv', 'RAM', ''),
    '18 CASING PC': ('casing.csv', 'Casing', ''),
    '20 VGA CARD': ('gpu.csv', 'GPU', ''),
    '22 POWER SUPPLY': ('psu.csv', 'PSU', ''),
    '25 FAN COOLER': ('cooling.csv', 'Cooling', ''),
}

OUT_DIR = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))),
                       'database', 'seeders', 'data')


def col_index(header, *keys):
    for i, h in enumerate(header):
        if any(k in h for k in keys):
            return i
    return -1


def main(xls_path):
    book = xlrd.open_workbook(xls_path)
    os.makedirs(OUT_DIR, exist_ok=True)

    per_file = {v[0]: [] for v in SHEET_MAP.values()}
    total = 0
    for sheet_name, (fname, category, brand_hint) in SHEET_MAP.items():
        try:
            sh = book.sheet_by_name(sheet_name)
        except xlrd.XLRDError:
            print(f'  ! sheet hilang: {sheet_name}')
            continue
        header = [str(sh.cell_value(1, c)).strip().lower() for c in range(sh.ncols)]
        code_c = 0
        bc_c = 3 if sh.ncols > 10 else 2
        name_c = col_index(header, 'nama', 'barang')
        price_c = col_index(header, 'price')
        unit_c = sh.ncols - 1
        if name_c < 0 or price_c < 0:
            print(f'  ! header tak dikenal di {sheet_name}: {header}')
            continue
        n = 0
        for r in range(sh.nrows):
            code = str(sh.cell_value(r, code_c)).strip()
            name = str(sh.cell_value(r, name_c)).strip()
            if not (code and name) or not code[:4].replace(' ', '').replace('.', '').isdigit():
                continue
            try:
                price = int(float(str(sh.cell_value(r, price_c)).strip() or 0))
            except ValueError:
                continue
            if price <= 0:
                continue
            barcode = str(sh.cell_value(r, bc_c)).strip() if bc_c < sh.ncols else ''
            unit = str(sh.cell_value(r, unit_c)).strip().upper() if unit_c < sh.ncols else ''
            per_file[fname].append([code, barcode, name, str(price), unit, sheet_name])
            n += 1
        print(f'  {sheet_name}: {n} produk')
        total += n

    for fname, rows in per_file.items():
        # dedup per code (ambil harga pertama)
        seen, deduped = set(), []
        for row in rows:
            if row[0] in seen:
                continue
            seen.add(row[0])
            deduped.append(row)
        with open(os.path.join(OUT_DIR, fname), 'w', newline='', encoding='utf-8') as f:
            w = csv.writer(f)
            w.writerow(['code', 'barcode', 'name', 'price', 'unit', 'sheet'])
            w.writerows(deduped)
        print(f'=> {fname}: {len(deduped)} baris (dari {len(rows)})')
    print(f'TOTAL: {total} produk excel -> {OUT_DIR}')


if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(__doc__)
        sys.exit(1)
    main(sys.argv[1])
