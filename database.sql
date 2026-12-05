-- Import lewat phpMyAdmin (XAMPP) atau: mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS kontainer_usaha CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE kontainer_usaha;

DROP TABLE IF EXISTS pesanan_item, log_harga, antrian, pesanan, item, unit;

CREATE TABLE unit (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lokasi ENUM('outdoor','indoor') NOT NULL,
  nama VARCHAR(100) NOT NULL,
  deskripsi VARCHAR(255) NOT NULL,
  harga BIGINT NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lokasi ENUM('outdoor','indoor') NOT NULL,
  kelas ENUM('biasa','sedang','tinggi') NOT NULL,
  nama VARCHAR(100) NOT NULL,
  spesifikasi VARCHAR(255) NOT NULL,
  harga BIGINT NOT NULL DEFAULT 0,
  cari_sendiri TINYINT(1) NOT NULL DEFAULT 0,
  wajib TINYINT(1) NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  whatsapp VARCHAR(20) NOT NULL,
  email VARCHAR(100) DEFAULT NULL,
  lokasi ENUM('outdoor','indoor') NOT NULL,
  unit_nama VARCHAR(100) NOT NULL,
  unit_harga BIGINT NOT NULL DEFAULT 0,
  kelas ENUM('biasa','sedang','tinggi') NOT NULL,
  total BIGINT NOT NULL,
  dp BIGINT NOT NULL,
  bukti VARCHAR(100) NOT NULL,
  status ENUM('menunggu','dikonfirmasi','ditolak') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE antrian (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_urut INT NOT NULL UNIQUE,
  pesanan_id INT NOT NULL UNIQUE,
  status ENUM('menunggu','diproses','selesai') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
);

CREATE TABLE log_harga (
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

CREATE TABLE pesanan_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  spesifikasi VARCHAR(255) NOT NULL,
  harga BIGINT NOT NULL DEFAULT 0,
  cari_sendiri TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
);

-- HARGA CONTOH: silakan ubah sesuai harga asli kamu
INSERT INTO unit (lokasi,nama,deskripsi,harga) VALUES
('outdoor','Kontainer 10 ft','Cocok untuk 1 usaha kecil, lahan sempit.',25000000),
('outdoor','Kontainer 20 ft','Ruang lebih luas, ada area pelanggan.',40000000),
('indoor','Meja Ruko Kecil','Meja counter 1,5 m untuk di dalam ruko.',8000000),
('indoor','Meja Ruko Besar','Meja counter 2,5 m dengan rak penyimpanan.',12000000);

-- OUTDOOR
INSERT INTO item (lokasi,kelas,nama,spesifikasi,harga,cari_sendiri) VALUES
('outdoor','biasa','Tablet','Android entry-level 8"',1500000,0),
('outdoor','biasa','CCTV','2 kamera standar + DVR',1800000,0),
('outdoor','biasa','Printer','Thermal basic (USB)',900000,0),
('outdoor','biasa','HP untuk konten','Cari sendiri (tidak termasuk)',0,1),
('outdoor','sedang','Tablet','Android mid-range 10"',3500000,0),
('outdoor','sedang','CCTV','4 kamera 2MP + DVR',3500000,0),
('outdoor','sedang','Printer','Thermal Bluetooth',1500000,0),
('outdoor','sedang','HP untuk konten','iPhone 11',4500000,0),
('outdoor','tinggi','Tablet','iPad generasi terbaru 10,9"',6500000,0),
('outdoor','tinggi','CCTV','4 kamera 2K + NVR + HDD',6500000,0),
('outdoor','tinggi','Printer','Thermal premium + auto-cutter',2800000,0),
('outdoor','tinggi','HP untuk konten','iPhone 14 (kualitas bagus)',9500000,0);

-- INDOOR (TV Android menggantikan HP)
INSERT INTO item (lokasi,kelas,nama,spesifikasi,harga,cari_sendiri) VALUES
('indoor','biasa','Tablet','Android entry-level 8"',1500000,0),
('indoor','biasa','CCTV','2 kamera standar + DVR',1800000,0),
('indoor','biasa','Printer','Thermal basic (USB)',900000,0),
('indoor','biasa','TV Android','Cari sendiri (tidak termasuk)',0,1),
('indoor','sedang','Tablet','Android mid-range 10"',3500000,0),
('indoor','sedang','CCTV','4 kamera 2MP + DVR',3500000,0),
('indoor','sedang','Printer','Thermal Bluetooth',1500000,0),
('indoor','sedang','TV Android','Smart TV Android 32" kualitas sedang',2200000,0),
('indoor','tinggi','Tablet','iPad generasi terbaru 10,9"',6500000,0),
('indoor','tinggi','CCTV','4 kamera 2K + NVR + HDD',6500000,0),
('indoor','tinggi','Printer','Thermal premium + auto-cutter',2800000,0),
('indoor','tinggi','TV Android','Smart TV Android 50" 4K kualitas bagus',6000000,0);
