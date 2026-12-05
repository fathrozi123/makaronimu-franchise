<?php
require_once 'includes/functions.php';
if (!rate_limit('cek-kode', 20, 600)) tolak_terlalu_sering();
$s = db()->prepare('SELECT kode,nama,unit_nama,kelas,total,dp,status FROM pesanan WHERE kode = ?');
$s->execute([$_GET['kode'] ?? '']);
$p = $s->fetch() or exit(header('Location: pilih-lokasi.php'));
$judul = 'Pembayaran Terkirim';
$kembali = 'index.php';
include 'includes/header.php';
?>
<h1>Bukti pembayaran sudah kami terima</h1>
<p class="sub">Admin akan memeriksa transfer Anda. Setelah dikonfirmasi, Anda otomatis masuk daftar antrian.</p>
<div class="ringkasan besar">
  <p>Kode pesanan <strong class="kode"><?= e($p['kode']) ?></strong></p>
  <p><?= e($p['unit_nama']) ?>, kelas <?= e(KELAS[$p['kelas']]['nama']) ?></p>
  <p>DP dikirim <?= rp($p['dp']) ?> dari total <?= rp($p['total']) ?></p>
  <p>Sisa pembayaran <?= rp($p['total'] - $p['dp']) ?></p>
</div>
<p class="catatan">Simpan kode pesanan. Cek posisi Anda di halaman antrian dengan kode tersebut.</p>
<div class="aksi"><a class="tombol" href="antrian.php?kode=<?= urlencode($p['kode']) ?>">Cek antrian saya</a></div>
<?php include 'includes/footer.php'; ?>
