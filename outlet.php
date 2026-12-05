<?php
require_once 'includes/functions.php';
require_once 'includes/home_data.php';
$o = cari_outlet((string)($_GET['id'] ?? ''));
if (!$o) { http_response_code(404); }
$judul_home = ($o ? $o['nama'] : 'Outlet tidak ditemukan') . ' - ' . USAHA_NAMA;
$deskripsi = $o ? 'Alamat, jam buka, dan petunjuk arah ' . $o['nama'] . '.' : 'Outlet tidak ditemukan.';
$aktif = 'outlet';
require 'includes/home_atas.php';
?>
<section class="halaman">
  <div class="wadah sempit">
    <a class="kembali" href="index.php#outlet">&larr; Semua outlet</a>
    <?php if (!$o): ?>
      <h1>Outlet tidak ditemukan</h1>
      <p class="paragraf">Outlet yang Anda cari tidak ada dalam daftar. Lihat daftar lengkap di halaman Home.</p>
    <?php else: $buka = outlet_buka($o); ?>
      <h1><?= e($o['nama']) ?></h1>
      <p class="wilayah"><?= e($o['wilayah']) ?></p>
      <p><span class="status <?= $buka ? 'buka' : 'tutup' ?>"><i></i><?= $buka ? 'Buka' : 'Tutup' ?> - <?= e($o['jam'][0]) ?> - <?= e($o['jam'][1]) ?> WIB</span>
        <?php if (!empty($o['rating'])): ?> <span class="rating"><?= ikon('bintang', 13) ?><b><?= number_format((float)$o['rating'], 1) ?></b><?= !empty($o['ulasan']) ? ' (' . (int)$o['ulasan'] . ' ulasan)' : '' ?></span><?php endif; ?></p>
      <p class="alamat besar"><?= ikon('pin', 16) ?><?= e($o['alamat']) ?></p>
      <div class="aksi-outlet aksi-lebar">
        <a class="tbl tbl-merah" href="<?= e(url_maps($o)) ?>" target="_blank" rel="noopener"><?= ikon('peta', 16) ?>Buka di Google Maps</a>
        <a class="tbl tbl-wa" href="<?= e(url_wa('Halo, saya ingin bertanya tentang ' . $o['nama'] . '.')) ?>" target="_blank" rel="noopener"><?= ikon('wa', 16) ?>Tanya lewat WhatsApp</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require 'includes/home_bawah.php'; ?>
