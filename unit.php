<?php
require_once 'includes/functions.php';
$lokasi = cek_lokasi($_GET['lokasi'] ?? '') or exit(header('Location: pilih-lokasi.php'));
$judul = $lokasi === 'outdoor' ? 'Pilih Kontainer' : 'Pilih Meja Ruko';
$langkah = 1;
$units = ambil_unit_list($lokasi);
$kembali = 'pilih-lokasi.php';
include 'includes/header.php';
?>
<h1><?= e($judul) ?></h1>
<p class="sub">Harga di bawah belum termasuk perlengkapan. Perlengkapan dipilih di langkah berikutnya lewat kelas.</p>
<div class="kisi">
<?php foreach ($units as $u): ?>
  <div class="kartu kartu-tautan">
    <h2><a href="kelas.php?lokasi=<?= $lokasi ?>&unit=<?= (int)$u['id'] ?>"><?= e($u['nama']) ?></a></h2>
    <p><?= e($u['deskripsi']) ?></p>
    <a class="tautan-contoh" href="galeri.php?lokasi=<?= $lokasi ?>&unit=<?= (int)$u['id'] ?>">Contoh gambar</a>
    <strong class="harga"><?= rp($u['harga']) ?></strong>
  </div>
<?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>
