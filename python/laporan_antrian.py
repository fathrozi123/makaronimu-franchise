"""
Laporan antrian dari database XAMPP.

Pasang dulu:   pip install mysql-connector-python
Pakai:
    python laporan_antrian.py                 # tampilkan antrian di terminal
    python laporan_antrian.py --csv antrian.csv   # simpan ke file CSV (bisa dibuka di Excel)
    python laporan_antrian.py --status menunggu   # filter status antrian
"""
import argparse
import csv

import mysql.connector

DB = dict(host="127.0.0.1", user="root", password="", database="kontainer_usaha")

SQL = """
SELECT a.no_urut, p.kode, p.nama, p.whatsapp, p.unit_nama, p.kelas,
       p.total, p.dp, (p.total - p.dp) AS sisa, a.status, a.created_at
FROM antrian a JOIN pesanan p ON p.id = a.pesanan_id
{where}
ORDER BY a.no_urut
"""


def rupiah(n):
    return "Rp " + f"{int(n):,}".replace(",", ".")


def aman_csv(v):
    """Cegah CSV injection: teks yang diawali = + - @ dianggap rumus oleh Excel, jadi diberi awalan '."""
    if isinstance(v, str) and v[:1] in ("=", "+", "-", "@", "\t", "\r"):
        return "'" + v
    return v


def ambil(status=None):
    conn = mysql.connector.connect(**DB)
    try:
        cur = conn.cursor(dictionary=True)
        if status:
            cur.execute(SQL.format(where="WHERE a.status = %s"), (status,))
        else:
            cur.execute(SQL.format(where=""))
        return cur.fetchall()
    finally:
        conn.close()


def main():
    ap = argparse.ArgumentParser(description="Laporan antrian Kontainer Usaha")
    ap.add_argument("--csv", help="nama file CSV tujuan")
    ap.add_argument("--status", choices=["menunggu", "diproses", "selesai"])
    args = ap.parse_args()

    rows = ambil(args.status)
    if not rows:
        print("Belum ada antrian.")
        return

    if args.csv:
        with open(args.csv, "w", newline="", encoding="utf-8-sig") as f:
            w = csv.DictWriter(f, fieldnames=rows[0].keys())
            w.writeheader()
            w.writerows({k: aman_csv(v) for k, v in r.items()} for r in rows)
        print(f"{len(rows)} baris disimpan ke {args.csv}")
        return

    print(f"{'No':<4}{'Kode':<18}{'Nama':<20}{'Pesanan':<28}{'Sisa bayar':<16}Status")
    print("-" * 95)
    for r in rows:
        pesanan = f"{r['unit_nama']} ({r['kelas']})"
        print(f"#{r['no_urut']:<3}{r['kode']:<18}{r['nama'][:19]:<20}{pesanan:<28}{rupiah(r['sisa']):<16}{r['status']}")
    total_sisa = sum(r["sisa"] for r in rows)
    print("-" * 95)
    print(f"Total {len(rows)} antrian, sisa pembayaran {rupiah(total_sisa)}")


if __name__ == "__main__":
    main()
