-- MIGRASI TERBARU (gabungan, aman dijalankan berulang kali; data pesanan & antrian tidak dihapus).
-- phpMyAdmin: klik database kontainer_usaha -> tab Import -> pilih file ini -> Import.
-- XAMPP memakai MariaDB sehingga sintaks IF NOT EXISTS didukung.
USE kontainer_usaha;

ALTER TABLE unit ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE item ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS log_harga (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref ENUM('unit','item') NOT NULL,
  ref_id INT NOT NULL,
  nama VARCHAR(160) NOT NULL,
  aksi ENUM('tambah','ubah_harga','ubah_data','nonaktifkan','aktifkan','hapus') NOT NULL,
  harga_lama BIGINT DEFAULT NULL,
  harga_baru BIGINT DEFAULT NULL,
  keterangan VARCHAR(255) DEFAULT NULL,
  admin VARCHAR(50) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- untuk database yang log_harga-nya dibuat dari versi lama (belum ada 'hapus')
ALTER TABLE log_harga MODIFY aksi ENUM('tambah','ubah_harga','ubah_data','nonaktifkan','aktifkan','hapus') NOT NULL;

-- simpan harga unit & rincian barang saat customer memesan (dipakai untuk tagihan Excel)
ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS unit_harga BIGINT NOT NULL DEFAULT 0 AFTER unit_nama;

CREATE TABLE IF NOT EXISTS pesanan_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  spesifikasi VARCHAR(255) NOT NULL,
  harga BIGINT NOT NULL DEFAULT 0,
  cari_sendiri TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
);

-- perlengkapan "wajib": customer tidak bisa melepas centangnya di halaman rincian
ALTER TABLE item ADD COLUMN IF NOT EXISTS wajib TINYINT(1) NOT NULL DEFAULT 0;
