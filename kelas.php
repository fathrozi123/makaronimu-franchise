<?php
require_once 'includes/functions.php';
$lokasi = cek_lokasi($_GET['lokasi'] ?? '') or exit(header('Location: pilih-lokasi.php'));
$unit = ambil_unit((int)($_GET['unit'] ?? 0), $lokasi) or exit(header("Location: unit.php?lokasi=$lokasi"));
$judul = 'Pilih Kelas';
$langkah = 2;
$kembali = "unit.php?lokasi=$lokasi";
include 'includes/header.php';
?>
<h1>Pilih kelas untuk <?= e($unit['nama']) ?></h1>
<p class="sub">Yang membedakan kelas adalah kualitas perlengkapannya. Harga di bawah adalah paket lengkap; di langkah berikutnya Anda bisa mencentang perlengkapan yang dibutuhkan saja.</p>
<div class="kisi tiga">
<?php foreach (KELAS as $kode => $k):
    $items = ambil_items($lokasi, $kode);
    $total = $unit['harga'] + total_items($items); ?>
  <a class="kartu kelas-<?= $kode ?>" href="rincian.php?lokasi=<?= $lokasi ?>&unit=<?= (int)$unit['id'] ?>&kelas=<?= $kode ?>">
    <h2><?= e($k['nama']) ?></h2>
    <p><?= e($k['ringkas']) ?></p>
    <ul class="daftar">
      <?php foreach ($items as $it): ?>
        <li><?= e($it['nama']) ?>: <?= $it['cari_sendiri'] ? '<em>cari sendiri</em>' : e($it['spesifikasi']) ?><?= !empty($it['wajib']) ? ' <span class="tag-wajib">wajib</span>' : '' ?></li>
      <?php endforeach; ?>
    </ul>
    <strong class="harga"><?= rp($total) ?></strong>
  </a>
<?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>
