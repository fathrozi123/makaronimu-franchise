<?php
// Nilai diambil dari environment (Docker .env). Kalau kosong, dipakai nilai bawaan di kanan (cocok untuk XAMPP).
function cfg_env(string $k, string $default): string {
    $v = getenv($k);
    return ($v === false || $v === '') ? $default : $v;
}

define('DB_HOST', cfg_env('DB_HOST', '127.0.0.1'));
define('DB_NAME', cfg_env('DB_NAME', 'kontainer_usaha'));
define('DB_USER', cfg_env('DB_USER', 'root'));
define('DB_PASS', cfg_env('DB_PASS', ''));

const DP_MINIMAL = 2000000;          // DP minimal Rp 2.000.000

// Login admin -> di Docker diisi lewat .env (ADMIN_USER, ADMIN_PASS)
define('ADMIN_USER', cfg_env('ADMIN_USER', 'admin'));
define('ADMIN_PASS', cfg_env('ADMIN_PASS', 'admin123'));

// Info rekening untuk pembayaran DP (di Docker diisi lewat .env)
define('BANK_NAMA',  cfg_env('BANK_NAMA',  'BCA'));
define('BANK_NOREK', cfg_env('BANK_NOREK', '1234567890'));
define('BANK_ATAS',  cfg_env('BANK_ATAS',  'Nama Pemilik Usaha'));

// Info usaha & kontak untuk halaman home (index.php) -> GANTI dengan data asli
const USAHA_NAMA   = 'Makaronimu';
const KONTAK_EMAIL = 'halo@makaronimu.id';
const KONTAK_WA    = '6285161561742';   // format internasional, tanpa + dan tanpa 0 di depan
const KONTAK_IG    = 'geraimakaronimu.official';      // username tanpa @
const KONTAK_TIKTOK = 'geraimakaronimu.official';     // username tanpa @

// ---- Pengaturan tambahan ----
// false = pesan error disembunyikan dari pengunjung (WAJIB false saat online)
define('APP_DEBUG', filter_var(cfg_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));

// Angka di halaman Home. Pastikan datanya benar sebelum online (ini klaim kepada calon mitra).
const HOME_ROI          = '2 - 3 Bulan';     // kartu "Estimasi ROI"
const HOME_ROYALTI      = '0%, Selamanya';   // kartu "Royalty Fee"
const HOME_JUMLAH_TITIK = 50;                // "Lebih dari N titik". Isi 0 untuk menyembunyikan kalimat itu.
