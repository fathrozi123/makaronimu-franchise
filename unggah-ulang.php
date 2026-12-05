<?php
// Pelanggan yang pembayarannya ditolak bisa mengirim ulang bukti transfer tanpa membuat pesanan baru.
require_once 'includes/functions.php';

$kode = trim((string)($_REQUEST['kode'] ?? ''));
if ($kode === '' || !rate_limit('ulang', 15, 600)) { if ($kode !== '') tolak_terlalu_sering(); header('Location: antrian.php'); exit; }

$s = db()->prepare("SELECT id, nama, whatsapp, unit_nama, kelas, dp, status, bukti FROM pesanan WHERE kode = ?");
$s->execute([$kode]);
$p = $s->fetch();

$error = [];
$selesai = false;
if ($p && $p['status'] === 'ditolak' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) exit('Sesi tidak valid. Muat ulang halaman.');
    if (!empty($_POST['website'])) exit('Permintaan ditolak.');

    // verifikasi sederhana: 8 digit terakhir nomor WhatsApp harus cocok dengan yang dipakai saat memesan
    $digit = fn($n) => substr(preg_replace('/\D/', '', (string)$n), -8);
    if (strlen($digit($_POST['whatsapp'] ?? '')) < 8 || $digit($_POST['whatsapp'] ?? '') !== $digit($p['whatsapp'])) {
        $error[] = 'Nomor WhatsApp tidak sama dengan nomor yang dipakai saat memesan.';
    }
    $bukti = validasi_bukti($_FILES['bukti'] ?? null, $error);

    if (!$error) {
        if (!move_uploaded_file($bukti['tmp'], BUKTI_DIR . $bukti['nama'])) throw new RuntimeException('Gagal menyimpan bukti transfer.');
        $u = db()->prepare("UPDATE pesanan SET bukti = ?, status = 'menunggu' WHERE id = ? AND status = 'ditolak'");
        $u->execute([$bukti['nama'], (int)$p['id']]);
        if ($u->rowCount() === 1) {
            if (preg_match('/^[a-f0-9]{24}\.(jpg|png|pdf)$/', (string)$p['bukti'])) @unlink(BUKTI_DIR . $p['bukti']);   // bukti lama dihapus
            $selesai = true;
        } else {
            @unlink(BUKTI_DIR . $bukti['nama']);
            $error[] = 'Status pesanan sudah berubah. Hubungi admin.';
        }
    }
}

$judul = 'Kirim Ulang Bukti';
$kembali = 'antrian.php?kode=' . urlencode($kode);
include 'includes/header.php';
?>
<h1>Kirim ulang bukti transfer</h1>
<?php if ($selesai): ?>
  <div class="ringkasan besar">
    <p>Bukti baru sudah kami terima untuk pesanan <strong class="kode"><?= e($kode) ?></strong>.</p>
    <p>Admin akan memeriksanya lagi. Setelah dikonfirmasi, Anda masuk daftar antrian.</p>
  </div>
  <div class="aksi"><a class="tombol" href="antrian.php?kode=<?= urlencode($kode) ?>">Cek status pesanan</a></div>
<?php elseif (!$p || $p['status'] !== 'ditolak'): ?>
  <p class="sub">Pesanan dengan kode ini tidak ditemukan atau tidak sedang berstatus ditolak. Periksa kode Anda atau hubungi admin.</p>
  <div class="aksi"><a class="tombol" href="antrian.php">Ke halaman antrian</a></div>
<?php else: ?>
  <p class="sub">Pesanan <?= e($kode) ?>: <?= e($p['unit_nama']) ?>, kelas <?= e(KELAS[$p['kelas']]['nama']) ?>, DP <?= rp($p['dp']) ?>. Unggah bukti transfer yang jelas dan terbaca.</p>
  <form method="post" enctype="multipart/form-data" class="form kecil">
    <?php if ($error): ?><div class="galat"><?php foreach ($error as $m) echo '<p>' . e($m) . '</p>'; ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="kode" value="<?= e($kode) ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Jangan diisi <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <label>Nomor WhatsApp saat memesan <input name="whatsapp" inputmode="tel" required></label>
    <label>Bukti transfer baru (JPG, PNG, PDF, maks 3 MB) <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required></label>
    <button class="tombol" type="submit">Kirim bukti baru</button>
  </form>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
