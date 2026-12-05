<?php
// variabel: $judul_home, $aktif ('home'|'contact')
$aktif = $aktif ?? 'home';

if (!function_exists('ikon')) {
    // Ikon garis sederhana (inline SVG, tanpa library)
    function ikon(string $n): string {
        $p = [
            'pin'    => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'daun'   => '<path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 15"/><path d="M5 19c3-5 6-8 10-10"/>',
            'api'    => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
            'truk'   => '<path d="M2 6h11v10H2zM13 9h4l3 3v4h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="16.5" cy="17.5" r="1.8"/>',
            'mahkota'=> '<path d="M3 8l4 4 5-7 5 7 4-4-2 11H5z"/>',
            'kalender'=> '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
            'main'   => '<path d="M8 5l11 7-11 7z"/>',
            'bintang'=> '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
            'hati'   => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
            'keranjang'=> '<path d="M4 9h16l-1.5 10h-13z"/><path d="M8 9l3-5M16 9l-3-5"/>',
            'peta'   => '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>',
            'toko'   => '<path d="M4 9l1.5-5h13L20 9M4 9h16v11H4zM4 9c0 2 3 2 4 0 1 2 3 2 4 0 1 2 3 2 4 0 1 2 4 2 4 0"/>',
            'wa'     => '<path d="M4 20l1.3-4.2A8 8 0 1 1 8.4 18.8z"/><path d="M9 9c0 3.5 2.5 6 6 6l1-1.5-2-1-1 .7c-1-.4-2-1.4-2.4-2.4l.7-1-1-2z"/>',
            'unduh'  => '<path d="M12 4v11M7.5 11L12 15.5 16.5 11M5 20h14"/>',
            'orang'  => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-4 3-6 7-6s7 2 7 6"/>',
            'grafik' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
            'ig'     => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6"/>',
            'tiktok' => '<path d="M14 4v10.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 4c.4 2.6 2 4 4.5 4.2"/>',
            'surel'  => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
            'sosmed' => '<path d="M4 5h16v11H9l-5 4z"/>',
            'persen' => '<path d="M19 5L5 19"/><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/>',
        ];
        return '<svg class="ik" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul_home ?? USAHA_NAMA) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style-beranda.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/style-beranda.css') ?>">
</head>
<body class="home">
<header class="home-atas">
  <?php
  // Logo: cukup tempel/ganti file di assets/img/ dengan nama logo.png / logo.webp / logo.jpg / logo.svg
  $logo_src = 'assets/img/logo.svg';
  foreach (['png', 'webp', 'jpg', 'jpeg', 'svg'] as $ext) {
      if (is_file(__DIR__ . '/../assets/img/logo.' . $ext)) { $logo_src = 'assets/img/logo.' . $ext; break; }
  }
  $logo_v = (int) @filemtime(__DIR__ . '/../' . $logo_src);
  ?>
  <a class="home-merek" href="index.php">
    <img class="home-logo" src="<?= e($logo_src) ?>?v=<?= $logo_v ?>" alt="Logo <?= e(USAHA_NAMA) ?>">
    <?= e(USAHA_NAMA) ?>
  </a>
  <nav class="home-menu" aria-label="Menu utama">
    <a href="index.php"<?= $aktif === 'home' ? ' aria-current="page"' : '' ?>>Beranda</a>
    <a href="index.php#kemitraan">Kemitraan Franchise</a>
    <a href="index.php#outlet">Lokasi Outlet</a>
  </nav>
  <div class="home-kanan">
    <a class="link-kontak" href="kontak.php"<?= $aktif === 'contact' ? ' aria-current="page"' : '' ?>>Contact</a>
    <a class="home-login" href="admin/<?= admin_login() ? 'index.php' : 'login.php' ?>"><?= admin_login() ? 'Panel Admin' : 'Login' ?></a>
    <a class="home-antrian" href="antrian.php" title="Lihat antrian"><?= ikon('orang') ?>Antrian</a>
  </div>
</header>
