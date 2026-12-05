<?php
require_once __DIR__ . '/../config.php';

// ---------- penanganan error: pengunjung tidak boleh melihat jalur server / detail database ----------
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e) {
    error_log('[kontainer-usaha] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); }
    if (APP_DEBUG) { echo '<pre>' . htmlspecialchars((string)$e) . '</pre>'; return; }
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Terjadi kesalahan</title><body style="font-family:system-ui,sans-serif;max-width:32rem;margin:15vh auto;padding:0 1.25rem;line-height:1.6">'
       . '<h1>Terjadi kesalahan</h1><p>Halaman tidak bisa ditampilkan saat ini. Silakan coba lagi beberapa saat lagi atau hubungi admin.</p>'
       . '<p><a href="/">Kembali ke Home</a></p></body>';
});

// ---------- sesi: cookie tidak bisa dibaca JavaScript, tidak ikut dikirim dari situs lain ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

const KELAS = [
    'biasa'  => ['nama' => 'Biasa',  'ringkas' => 'Perlengkapan paling hemat. Perangkat konten dicari sendiri.'],
    'sedang' => ['nama' => 'Sedang', 'ringkas' => 'Perlengkapan kualitas menengah, sudah termasuk perangkat konten.'],
    'tinggi' => ['nama' => 'Tinggi', 'ringkas' => 'Perlengkapan kualitas terbaik, sudah termasuk perangkat konten premium.'],
];

function cek_lokasi($l): ?string { return in_array($l, ['outdoor', 'indoor'], true) ? $l : null; }
function cek_kelas($k): ?string { return isset(KELAS[$k]) ? $k : null; }

function ambil_unit_list(string $lokasi): array {
    $s = db()->prepare('SELECT * FROM unit WHERE lokasi = ? AND aktif = 1 ORDER BY harga');
    $s->execute([$lokasi]);
    return $s->fetchAll();
}
function ambil_unit(int $id, string $lokasi): ?array {
    $s = db()->prepare('SELECT * FROM unit WHERE id = ? AND lokasi = ? AND aktif = 1');
    $s->execute([$id, $lokasi]);
    return $s->fetch() ?: null;
}
function ambil_items(string $lokasi, string $kelas): array {
    $s = db()->prepare('SELECT * FROM item WHERE lokasi = ? AND kelas = ? AND aktif = 1 ORDER BY id');
    $s->execute([$lokasi, $kelas]);
    return $s->fetchAll();
}
function total_items(array $items): int {
    return (int)array_sum(array_column($items, 'harga'));
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_cek(): bool {
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
}
function butuh_admin(): void {
    if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
}

// ---------- fungsi untuk area admin ----------
function admin_login(): bool { return !empty($_SESSION['admin']); }
function admin_nama(): string { return $_SESSION['admin_nama'] ?? ADMIN_USER; }

// Terima "1500000", "1.500.000", "1,500,000". Tolak huruf, minus, desimal, kosong.
function angka_dari($s): ?int {
    $s = preg_replace('/[\s.,]/', '', (string)$s);
    if ($s === '' || !ctype_digit($s) || strlen($s) > 11) return null;
    return (int)$s;
}

// Pesan sekali tampil (setelah redirect)
function flash(?string $teks = null, string $tipe = 'ok'): ?array {
    if ($teks !== null) { $_SESSION['flash'] = ['teks' => $teks, 'tipe' => $tipe]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function catat_log(string $ref, int $id, string $nama, string $aksi, ?int $lama = null, ?int $baru = null, string $ket = ''): void {
    $s = db()->prepare('INSERT INTO log_harga (ref, ref_id, nama, aksi, harga_lama, harga_baru, keterangan, admin)
                        VALUES (?,?,?,?,?,?,?,?)');
    $s->execute([$ref, $id, $nama, $aksi, $lama, $baru, $ket !== '' ? mb_substr($ket, 0, 255) : null, admin_nama()]);
}

// ---------- pilihan perlengkapan oleh customer ----------
/** Baca pilihan dari form (sel=1 + pilih[]). null = parameter tidak ada, artinya semua perlengkapan terpilih. */
function baca_pilihan(array $src): ?array {
    if (empty($src['sel'])) return null;
    $raw = $src['pilih'] ?? [];
    if (!is_array($raw)) $raw = [];
    return array_values(array_unique(array_map('intval', $raw)));
}
/** Saring daftar perlengkapan. Barang "cari sendiri" (data lama) dan barang "wajib" selalu ikut, apa pun yang dikirim customer. */
function saring_items(array $semua, ?array $ids): array {
    if ($ids === null) return $semua;
    return array_values(array_filter($semua, fn($it) => $it['cari_sendiri'] || !empty($it['wajib']) || in_array((int)$it['id'], $ids, true)));
}
/** Id perlengkapan yang benar-benar dipilih (tanpa barang "cari sendiri"). */
function id_item_terpilih(array $items): array {
    return array_values(array_map(fn($i) => (int)$i['id'], array_filter($items, fn($i) => !$i['cari_sendiri'])));
}

/** Query string pesanan (lokasi, unit, kelas, perlengkapan terpilih) untuk berpindah antar halaman. */
function query_pesan(string $lokasi, int $unitId, string $kelas, array $idPilih): string {
    return http_build_query(['lokasi' => $lokasi, 'unit' => $unitId, 'kelas' => $kelas, 'sel' => 1, 'pilih' => $idPilih]);
}

/** Satu pesanan lengkap dengan rincian dan nomor antrian (untuk invoice/tagihan). */
function ambil_pesanan_lengkap(int $id): ?array {
    $pdo = db();
    $s = $pdo->prepare('SELECT p.*, a.no_urut FROM pesanan p LEFT JOIN antrian a ON a.pesanan_id = p.id WHERE p.id = ?');
    $s->execute([$id]);
    $p = $s->fetch();
    if (!$p) return null;
    $si = $pdo->prepare('SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id');
    $si->execute([$id]);
    $items = $si->fetchAll();

    // Pesanan lama (dibuat sebelum rincian disimpan): susun ulang rinciannya HANYA jika harga unit + semua
    // perlengkapan kelas itu sekarang tepat sama dengan total pesanan. Kalau tidak cocok, tidak menebak.
    if (!$items && (int)$p['unit_harga'] === 0) {
        $su = $pdo->prepare('SELECT * FROM unit WHERE lokasi = ? AND nama = ? ORDER BY aktif DESC, id DESC LIMIT 1');
        $su->execute([$p['lokasi'], $p['unit_nama']]);
        $unit = $su->fetch();
        $semua = ambil_items($p['lokasi'], $p['kelas']);
        if ($unit && (int)$unit['harga'] + total_items($semua) === (int)$p['total']) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE pesanan SET unit_harga = ? WHERE id = ?')->execute([(int)$unit['harga'], $id]);
                $ins = $pdo->prepare('INSERT INTO pesanan_item (pesanan_id,nama,spesifikasi,harga,cari_sendiri) VALUES (?,?,?,?,?)');
                foreach ($semua as $it) $ins->execute([$id, $it['nama'], $it['spesifikasi'], (int)$it['harga'], (int)$it['cari_sendiri']]);
                $pdo->commit();   // rincian dikunci supaya perubahan harga berikutnya tidak memengaruhi pesanan ini
                $p['unit_harga'] = (int)$unit['harga'];
                $si->execute([$id]);
                $items = $si->fetchAll();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
            }
        }
    }
    return ['p' => $p, 'items' => $items, 'no_antrian' => $p['no_urut'] ? (int)$p['no_urut'] : null];
}


// ---------- pembatasan permintaan (tanpa database; catatan disimpan di folder sementara server) ----------
/** IP pengunjung. Hanya REMOTE_ADDR yang dipercaya; kalau di belakang proxy/Cloudflare, atur server agar REMOTE_ADDR berisi IP asli. */
function ip_klien(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'); }

/** true = permintaan boleh lanjut, false = sudah melewati batas. Maksimal $maks permintaan per $detik untuk kunci + IP yang sama. */
function rate_limit(string $kunci, int $maks, int $detik): bool {
    $dir = sys_get_temp_dir() . '/kontainer-rl';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $fp = @fopen($dir . '/' . hash('sha256', $kunci . '|' . ip_klien()) . '.json', 'c+');
    if (!$fp) return true;   // gagal menulis catatan: jangan sampai pengunjung asli ikut terblokir
    flock($fp, LOCK_EX);
    $catatan = json_decode((string)stream_get_contents($fp), true);
    $sekarang = time();
    $catatan = array_values(array_filter(is_array($catatan) ? $catatan : [], fn($t) => is_int($t) && $t > $sekarang - $detik));
    $boleh = count($catatan) < $maks;
    if ($boleh) $catatan[] = $sekarang;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($catatan));
    flock($fp, LOCK_UN); fclose($fp);
    return $boleh;
}

/** Hentikan permintaan dengan pesan "terlalu sering" (HTTP 429). */
function tolak_terlalu_sering(): void {
    http_response_code(429);
    header('Retry-After: 600');
    exit('Terlalu banyak permintaan dari alamat Anda. Tunggu beberapa menit lalu coba lagi.');
}

// ---------- pesanan & bukti transfer ----------
/** Kode pesanan, 19 karakter (kolom database 20): KTN-yymmdd-XXXXXXXX. 8 heks = 4 miliar kemungkinan, tidak bisa ditebak lewat coba-coba. */
function kode_pesanan(): string { return 'KTN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4))); }

const BUKTI_DIR = __DIR__ . '/../uploads/';

/**
 * Periksa file bukti transfer. Mengembalikan ['tmp' => ..., 'nama' => ...] bila valid, atau null dan mengisi $error.
 * File baru dipindahkan oleh pemanggil setelah semua pemeriksaan lain lolos.
 */
function validasi_bukti($f, array &$error): ?array {
    $kode = is_array($f) ? ($f['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) { $error[] = 'Ukuran bukti maksimal 3 MB.'; return null; }   // ditolak PHP sebelum sampai ke sini
    if ($kode === UPLOAD_ERR_NO_FILE) { $error[] = 'Bukti transfer wajib diunggah.'; return null; }
    if ($kode !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { $error[] = 'Bukti gagal diunggah. Coba pilih file lagi.'; return null; }
    $ok = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($ok[$mime])) { $error[] = 'Bukti harus berupa JPG, PNG, atau PDF.'; return null; }
    if ($f['size'] > 3 * 1024 * 1024) { $error[] = 'Ukuran bukti maksimal 3 MB.'; return null; }
    return ['tmp' => $f['tmp_name'], 'nama' => bin2hex(random_bytes(12)) . '.' . $ok[$mime]];
}


// ---------- foto contoh unit (galeri) ----------
/**
 * Foto galeri sebuah unit, urut nama file. Sumbernya (yang pertama ada yang dipakai):
 *   1. assets/img/unit/<id unit>/  -> foto khusus unit itu
 *   2. assets/img/contoh/          -> foto contoh bersama untuk semua unit
 *   3. assets/img/outdoor.jpg / indoor.jpg
 * Keterangan diambil dari nama file: "2-papan-nama.jpg" -> "Papan nama".
 * @return array<int, array{file?:string, src:string, ket:string}>
 */
function foto_dari_folder(string $rel): array {
    $dir = __DIR__ . '/../' . $rel;
    $berkas = is_dir($dir) ? (scandir($dir) ?: []) : [];
    natcasesort($berkas);
    $hasil = [];
    foreach ($berkas as $f) {
        if (!preg_match('/^(?:\d+-?)?(.*)\.(jpe?g|png|webp)$/i', $f, $m)) continue;
        $ket = trim(str_replace(['-', '_'], ' ', $m[1]));
        $hasil[] = ['file' => $f, 'src' => $rel . '/' . rawurlencode($f), 'ket' => $ket !== '' ? ucfirst($ket) : 'Foto ' . (count($hasil) + 1)];
    }
    return $hasil;
}
function foto_unit(array $u): array {
    $hasil = foto_dari_folder('assets/img/unit/' . (int)$u['id']) ?: foto_dari_folder('assets/img/contoh');
    if (!$hasil) $hasil[] = ['src' => 'assets/img/' . ($u['lokasi'] === 'indoor' ? 'indoor' : 'outdoor') . '.jpg', 'ket' => 'Contoh tampilan'];
    return $hasil;
}

// ---------- kelola foto contoh unit (dipakai admin/harga.php) ----------
const FOTO_MAKS_PER_UNIT = 24;
const FOTO_MAKS_BYTE = 3 * 1024 * 1024;   // 3 MB per foto

function foto_folder_unit(int $id): string { return __DIR__ . '/../assets/img/unit/' . $id; }

/** Foto milik unit itu sendiri. Kosong = unit memakai foto contoh bersama. */
function foto_khusus_unit(int $id): array { return foto_dari_folder('assets/img/unit/' . $id); }

/**
 * Simpan foto sebagai JPEG baru: diputar sesuai EXIF (foto HP), disusutkan ke maks 1600 px, metadata dibuang.
 * Tanpa ekstensi GD, file asli dipindahkan apa adanya. Mengembalikan nama file yang tersimpan, atau null.
 */
function simpan_foto_aman(string $tmp, string $mime, string $folder, string $dasar): ?string {
    $bisaGd = function_exists('imagecreatetruecolor') && function_exists('imagejpeg');
    $baca = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$mime] ?? null;
    if ($bisaGd && $baca && function_exists($baca)) {
        $im = @$baca($tmp);
        if ($im) {
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $ex = @exif_read_data($tmp);
                $putar = [3 => 180, 6 => -90, 8 => 90][(int)($ex['Orientation'] ?? 1)] ?? 0;
                if ($putar && ($r = imagerotate($im, $putar, 0))) { imagedestroy($im); $im = $r; }
            }
            $w = imagesx($im); $h = imagesy($im);
            $maks = 1600;
            if (max($w, $h) > $maks) {
                $sk = $maks / max($w, $h);
                $nw = max(1, (int)round($w * $sk)); $nh = max(1, (int)round($h * $sk));
                $kecil = imagecreatetruecolor($nw, $nh);
                imagefill($kecil, 0, 0, imagecolorallocate($kecil, 255, 255, 255));
                imagecopyresampled($kecil, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($im); $im = $kecil;
            } else {   // PNG/WebP transparan -> latar putih supaya tidak jadi hitam di JPEG
                $rata = imagecreatetruecolor($w, $h);
                imagefill($rata, 0, 0, imagecolorallocate($rata, 255, 255, 255));
                imagecopy($rata, $im, 0, 0, 0, 0, $w, $h);
                imagedestroy($im); $im = $rata;
            }
            $nama = $dasar . '.jpg';
            $ok = imagejpeg($im, $folder . '/' . $nama, 85);
            imagedestroy($im);
            return $ok ? $nama : null;
        }
    }
    $nama = $dasar . '.' . ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
    return move_uploaded_file($tmp, $folder . '/' . $nama) ? $nama : null;
}

/** Tambah foto (input multiple name="foto[]") ke unit. Mengembalikan jumlah foto yang berhasil; alasan gagal diisi ke $galat. */
function tambah_foto_unit(int $id, $files, array &$galat): int {
    if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) { $galat[] = 'Pilih foto dulu.'; return 0; }
    $folder = foto_folder_unit($id);
    $ada = count(foto_khusus_unit($id));
    $ok = 0; $dipilih = 0;
    $stamp = (int)(microtime(true) * 1000);
    foreach ($files['name'] as $k => $nama) {
        $err = $files['error'][$k] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) continue;
        $dipilih++;
        $label = '"' . mb_substr((string)$nama, 0, 40) . '"';
        $tmp = (string)($files['tmp_name'][$k] ?? '');
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { $galat[] = "$label terlalu besar (maksimal 3 MB)."; continue; }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) { $galat[] = "$label gagal diunggah."; continue; }
        if ((int)$files['size'][$k] > FOTO_MAKS_BYTE) { $galat[] = "$label terlalu besar (maksimal 3 MB)."; continue; }
        if ($ada + $ok >= FOTO_MAKS_PER_UNIT) { $galat[] = 'Maksimal ' . FOTO_MAKS_PER_UNIT . ' foto per unit.'; break; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $info = @getimagesize($tmp);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !$info || $info[0] < 1 || $info[1] < 1) {
            $galat[] = "$label bukan gambar JPG, PNG, atau WebP."; continue;
        }
        if ($info[0] * $info[1] > 40000000) { $galat[] = "$label resolusinya terlalu besar."; continue; }   // cegah kehabisan memori saat diproses
        if (!is_dir($folder) && !@mkdir($folder, 0755, true)) { $galat[] = 'Folder foto tidak bisa dibuat. Pastikan folder assets/img boleh ditulis.'; break; }
        if (simpan_foto_aman($tmp, $mime, $folder, ($stamp + $k) . '-foto')) $ok++;
        else $galat[] = "$label gagal disimpan.";
    }
    if (!$dipilih && !$galat) $galat[] = 'Pilih foto dulu.';
    return $ok;
}

/** Hapus satu foto milik unit. Hanya file gambar di folder unit itu yang bisa dihapus. */
function hapus_foto_unit(int $id, string $file): bool {
    $file = basename($file);
    if ($file === '' || !preg_match('/\.(jpe?g|png|webp)$/i', $file)) return false;
    $path = foto_folder_unit($id) . '/' . $file;
    return is_file($path) && @unlink($path);
}
/** Hapus semua foto milik unit (dipanggil saat unit dihapus supaya id yang dipakai ulang tidak mewarisi foto lama). */
function hapus_semua_foto_unit(int $id): void {
    foreach (foto_khusus_unit($id) as $f) hapus_foto_unit($id, $f['file']);
    @rmdir(foto_folder_unit($id));
}
