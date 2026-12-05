# Kontainer Usaha (PHP + HTML + Python + MySQL)

Alur: Outdoor/Indoor -> pilih unit (kontainer / meja ruko) -> kelas (Biasa, Sedang, Tinggi) -> rincian biaya -> bayar DP (min Rp 2.000.000) -> admin konfirmasi -> otomatis masuk antrian.

## Cara menjalankan (XAMPP)
1. Salin folder `kontainer-usaha` ke `C:\xampp\htdocs\`.
2. Buka XAMPP Control Panel, Start **Apache** dan **MySQL**.
3. Buka http://localhost/phpmyadmin -> tab Import -> pilih `database.sql` -> Go.
4. Buka http://localhost/kontainer-usaha/
5. Admin: http://localhost/kontainer-usaha/admin/login.php (default `admin` / `admin123`).

## Ubah harga & isi paket
Edit tabel `unit` (harga kontainer/meja) dan `item` (perlengkapan per lokasi dan kelas) lewat phpMyAdmin. Semua harga di file SQL hanyalah contoh.

## Pengaturan
`config.php`: koneksi database, DP minimal, login admin, dan nomor rekening. Ganti password admin sebelum online.

## Python
```
cd python
pip install -r requirements.txt
python laporan_antrian.py
python laporan_antrian.py --csv antrian.csv
```

## Struktur
- `index.php` pilih outdoor/indoor
- `unit.php` pilih kontainer / meja ruko
- `kelas.php` pilih kelas
- `rincian.php` rincian biaya
- `sk.php` Syarat & Ketentuan (wajib dicentang setuju sebelum bayar DP)
- `bayar.php` form DP + upload bukti
- `sukses.php` kode pesanan
- `antrian.php` daftar antrian publik + cek dengan kode
- `admin/` konfirmasi pembayaran, kelola status antrian

## Update: Admin harga & barang
- Tombol **Login Admin** hanya ada di halaman Home (pojok kanan atas). Halaman lain (pilih lokasi sampai bayar DP) memakai tombol **Home** di posisi yang sama. Setelah login muncul menu: Pesanan, Harga & Barang, Riwayat Harga.
- **Database lama (sudah berisi pesanan)**: import `migrasi.sql` saja, JANGAN import ulang `database.sql` karena akan menghapus pesanan.
- **Instal baru**: import `database.sql` seperti biasa.
- Harga yang diubah hanya berlaku untuk pesanan baru. Pesanan lama menyimpan total dan DP sendiri.
- Barang yang dinonaktifkan disembunyikan dari customer, tidak dihapus. Semua perubahan tercatat di Riwayat Harga.

## Pembaruan: pilih perlengkapan, invoice PDF, tema merah
- **Rincian biaya** sekarang berupa daftar centang. Customer bisa memilih perlengkapan yang dibutuhkan (unit tetap wajib), total berubah langsung, dan hanya yang dicentang yang masuk pesanan serta invoice. Server menghitung ulang total, jadi harga tidak bisa dimanipulasi dari browser.
- **Invoice PDF**: di halaman admin > Pesanan, klik **Invoice PDF** (kop merah, data customer, tabel rincian, total, DP, sisa tagihan, terbilang, info rekening).
- Pembuat PDF memakai FPDF (folder `lib/fpdf`, lisensi bebas pakai, lihat `lib/fpdf/license.txt`). Tidak perlu instal apa pun.
- Halaman pemesanan dan admin kini berlatar merah seperti Home.
- **Wajib import `migrasi.sql`** (gabungan, aman diulang) agar rincian tiap pesanan tersimpan.
- Invoice memakai `USAHA_NAMA`, `KONTAK_WA`, `KONTAK_EMAIL`, `BANK_*` dari `config.php`.

## Pembaruan: perlengkapan wajib
- Di admin > Harga & Barang, opsi **Cari sendiri** diganti **Wajib**. Barang yang dicentang Wajib otomatis tercentang dan tidak bisa dilepas customer di halaman rincian (dicek ulang di server, jadi tidak bisa dilewati lewat URL).
- Barang wajib tetap punya harga dan ikut masuk total, pesanan, dan invoice.
- **Import `migrasi.sql`** untuk menambah kolom `wajib`. Barang lama bertanda "cari sendiri" tetap tampil seperti semula sampai disimpan ulang dari admin (setelah itu menjadi barang berharga biasa).

## Pembaruan: halaman Syarat & Ketentuan (S&K)
- Alur baru: Rincian -> **S&K** -> Bayar DP. Tombol di halaman rincian kini menuju `sk.php`.
- Customer harus mencentang persetujuan; tombol lanjut baru aktif setelah dicentang. Persetujuan juga dicek di server (sesi), jadi membuka `bayar.php` langsung lewat URL akan dikembalikan ke S&K.
- Isi S&K ada di array `$syarat` di `sk.php`, ubah sesuai kebijakan usaha.
- Upload bukti di `bayar.php`: setelah file dipilih, kotak berubah hijau dengan tanda centang, nama file, ukuran, dan pratinjau gambar. File salah format atau lebih dari 3 MB ditandai merah.

## Pembaruan: Home baru + perbaikan keamanan

**Sebelum online, cek:**
- `config.php`: `APP_DEBUG` harus `false`; isi `HOME_ROI`, `HOME_ROYALTI`, `HOME_JUMLAH_TITIK` dengan data yang benar (ini klaim kepada calon mitra).
- `includes/home_data.php` -> `daftar_outlet()`: daftar outlet, alamat, dan rating masih CONTOH dari desain. Ganti, atau hapus kunci `rating`/`ulasan` agar bintang tidak tampil.
- Foto: letakkan `assets/img/hero.jpg` (atau .png/.webp) dan `assets/img/tentang.jpg` untuk mengganti ilustrasi bawaan. Otomatis terpakai.
- `legal.php` adalah draf Syarat & Kebijakan Privasi; mohon ditinjau sebelum dipublikasikan.
- Folder `uploads/` ditutup lewat `.htaccess` (Apache). Di Nginx tambahkan `location ^~ /uploads/ { deny all; }`. Bukti dilihat admin lewat `admin/bukti.php`.
- Rate limit memakai IP dari `REMOTE_ADDR`; di belakang proxy/Cloudflare pastikan server meneruskan IP asli.

**Halaman baru:** `outlet.php`, `legal.php`, `unggah-ulang.php` (kirim ulang bukti jika ditolak), `proposal.php` (PDF dari harga di database).

## Pembaruan: contoh gambar tiap unit
- Di halaman pilih kontainer / pilih meja ruko, tiap kartu punya tautan **Contoh gambar** yang membuka `galeri.php`: galeri foto untuk umum (tanpa login), ketuk foto untuk layar penuh lalu geser.
- **Admin > Harga & Barang**: di bawah tiap kontainer / meja ruko ada panel **Contoh gambar** untuk menambah (bisa banyak sekaligus) dan menghapus foto. Foto JPG/PNG/WebP, maksimal 3 MB per foto, hingga 24 foto per unit. Foto diputar sesuai arah aslinya, diperkecil maksimal 1600 px, dan disimpan sebagai JPEG.
- Foto tersimpan di folder `assets/img/unit/<id unit>/` (tanpa perubahan database). Unit yang belum punya foto sendiri memakai foto contoh bersama di `assets/img/contoh/`. Menghapus unit ikut menghapus fotonya. Perubahan foto tercatat di Riwayat Harga.
- Folder `assets/img/unit` harus bisa ditulis oleh Apache (di XAMPP Windows biasanya sudah bisa). Kalau unggahan gagal, cek juga `upload_max_filesize` dan `post_max_size` di php.ini.
