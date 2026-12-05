<?php
require_once 'includes/functions.php';
$judul_home = 'Contact - ' . USAHA_NAMA;
$aktif = 'contact';
$wa_tampil = '+' . substr(KONTAK_WA, 0, 2) . ' ' . substr(KONTAK_WA, 2, 3) . '-' . substr(KONTAK_WA, 5, 4) . '-' . substr(KONTAK_WA, 9);
require 'includes/home_atas_beranda.php';
?>
<main>
<section class="home-bagian kontak-halaman">
  <h1>Contact</h1>
  <p class="home-sub">Ada pertanyaan soal produk atau unit usaha? Hubungi admin kami.</p>
  <ul class="home-kontak">
    <li><span><?= ikon('wa') ?> WhatsApp Admin</span><a href="https://wa.me/<?= e(KONTAK_WA) ?>" target="_blank" rel="noopener"><?= e($wa_tampil) ?></a></li>
    <li><span>Email</span><a href="mailto:<?= e(KONTAK_EMAIL) ?>"><?= e(KONTAK_EMAIL) ?></a></li>
    <li><span>Instagram</span><a href="https://instagram.com/<?= e(KONTAK_IG) ?>" target="_blank" rel="noopener">@<?= e(KONTAK_IG) ?></a></li>
    <li><span>TikTok</span><a href="https://www.tiktok.com/@<?= e(KONTAK_TIKTOK) ?>" target="_blank" rel="noopener">@<?= e(KONTAK_TIKTOK) ?></a></li>
  </ul>
</section>
</main>
<?php require 'includes/home_bawah_beranda.php'; ?>
