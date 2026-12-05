<?php
require_once 'includes/functions.php';
$judul = 'Pilih Jenis Kemitraan';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pilih Jenis Kemitraan</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="beranda">
<div class="pojok">
  <a href="antrian.php">Lihat antrian</a>
  <a class="home" href="index.php">Home</a>
</div>
<h1 class="judul-beranda">Pilih Type Kemitraan</h1>
<div class="dua-pilihan">
  <a class="pilihan outdoor" href="unit.php?lokasi=outdoor">
    <span class="nama">Outdoor</span>
    <span class="ket">Kontainer usaha lengkap dengan perlengkapan, siap ditaruh di lahan Anda.</span>
  </a>
  <a class="pilihan indoor" href="unit.php?lokasi=indoor">
    <span class="nama">Indoor</span>
    <span class="ket">Meja ruko lengkap dengan perlengkapan, untuk usaha di dalam ruangan.</span>
  </a>
</div>
</body>
</html>