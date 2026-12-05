<?php
// variabel: $judul_home, $deskripsi (opsional), $aktif ('home'|'contact'|'outlet'|'legal')
require_once __DIR__ . '/home_data.php';
$aktif = $aktif ?? 'home';
$deskripsi = $deskripsi ?? 'Camilan makaroni pedas gurih khas Nusantara dan peluang kemitraan franchise dengan paket lengkap siap jualan.';
$login_url = 'admin/' . (admin_login() ? 'index.php' : 'login.php');
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul_home ?? USAHA_NAMA) ?></title>
<meta name="description" content="<?= e($deskripsi) ?>">
<meta property="og:title" content="<?= e($judul_home ?? USAHA_NAMA) ?>">
<meta property="og:description" content="<?= e($deskripsi) ?>">
<link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/home.css">
</head>
<body class="situs">
<a class="lompat" href="#isi">Langsung ke konten</a>
<header class="hd">
  <div class="hd-dalam">
    <a class="logo" href="index.php"><img src="assets/img/logo.svg" width="34" height="34" alt=""><span><?= e(USAHA_NAMA) ?></span></a>
    <button class="nav-tombol" type="button" aria-expanded="false" aria-controls="menu-utama" aria-label="Buka menu"><?= ikon('menu', 22) ?></button>
    <nav class="nav" id="menu-utama" aria-label="Menu utama">
      <a href="index.php"<?= $aktif === 'home' ? ' class="aktif" aria-current="page"' : '' ?>>Beranda</a>
      <a href="index.php#tentang">Menu &amp; Rasa</a>
      <a href="index.php#kemitraan">Kemitraan Franchise</a>
      <a href="index.php#outlet">Lokasi Outlet</a>
      <a class="nav-kontak" href="kontak.php"<?= $aktif === 'contact' ? ' aria-current="page"' : '' ?>>Contact</a>
    </nav>
    <div class="hd-kanan">
      <a class="teks-kontak<?= $aktif === 'contact' ? ' aktif' : '' ?>" href="kontak.php">Contact</a>
      <a class="tbl tbl-merah tbl-kecil" href="<?= e($login_url) ?>"><?= admin_login() ? 'Panel' : 'Login' ?></a>
      <a class="ikon-user" href="<?= e($login_url) ?>" aria-label="<?= admin_login() ? 'Panel admin' : 'Login admin' ?>"><?= ikon('user', 16) ?></a>
    </div>
  </div>
</header>
<main id="isi">
