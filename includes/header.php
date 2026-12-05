<?php
// variabel: $judul, $root ('' atau '../'), $langkah (0-5), $kembali (url), $menu_admin ('pesanan'|'harga'|'riwayat')
$root = $root ?? '';
$langkah = $langkah ?? null;
$nama_langkah = ['Type', 'Unit', 'Kelas', 'Rincian', 'S&K', 'Bayar DP'];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Kontainer Usaha') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $root ?>assets/style.css">
</head>
<body class="tema">
<header class="atas">
  <a class="merek" href="<?= $root ?>index.php">Kontainer Usaha</a>
  <nav>
    <a href="<?= $root ?>antrian.php">Lihat antrian</a>
    <a class="btn-home" href="<?= $root ?>index.php">Home</a>
  </nav>
</header>
<?php if (!empty($menu_admin)): ?>
<nav class="menu-admin" aria-label="Menu admin">
  <a href="<?= $root ?>admin/index.php" class="<?= $menu_admin === 'pesanan' ? 'aktif' : '' ?>">Pesanan</a>
  <a href="<?= $root ?>admin/harga.php" class="<?= $menu_admin === 'harga' ? 'aktif' : '' ?>">Harga &amp; Barang</a>
  <a href="<?= $root ?>admin/riwayat.php" class="<?= $menu_admin === 'riwayat' ? 'aktif' : '' ?>">Riwayat Harga</a>
  <a href="<?= $root ?>pilih-lokasi.php">Lihat sisi customer</a>
  <a class="keluar-menu" href="<?= $root ?>admin/logout.php">Keluar</a>
</nav>
<?php endif; ?>
<?php if ($langkah !== null): ?>
<ol class="langkah" aria-label="Tahapan pemesanan">
  <?php foreach ($nama_langkah as $i => $n): ?>
    <li class="<?= $i < $langkah ? 'selesai' : ($i === $langkah ? 'aktif' : '') ?>"><?= e($n) ?></li>
  <?php endforeach; ?>
</ol>
<?php endif; ?>
<main class="wadah">
<?php if (!empty($kembali)): ?>
  <a class="tombol-kembali" href="<?= e($kembali) ?>">Kembali</a>
<?php endif; ?>
