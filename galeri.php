<?php
// Halaman umum (tanpa login): galeri contoh gambar sebuah unit, seperti galeri foto di HP.
require_once 'includes/functions.php';
$lokasi = cek_lokasi($_GET['lokasi'] ?? '') or exit(header('Location: pilih-lokasi.php'));
$unit = ambil_unit((int)($_GET['unit'] ?? 0), $lokasi) or exit(header("Location: unit.php?lokasi=$lokasi"));
$judul = 'Contoh Gambar ' . $unit['nama'];
$kembali = "unit.php?lokasi=$lokasi";
$fotos = foto_unit($unit);
include 'includes/header.php';
?>
<h1>Contoh Gambar</h1>
<p class="sub"><?= e($unit['nama']) ?> &middot; <?= count($fotos) ?> foto. Ketuk foto untuk melihat layar penuh, geser untuk foto berikutnya.</p>
<div class="galeri-hp">
<?php foreach ($fotos as $i => $f): ?>
  <a class="gal-thumb" href="<?= e($f['src']) ?>"><img src="<?= e($f['src']) ?>" alt="<?= e($unit['nama'] . ' - ' . $f['ket']) ?>" loading="lazy"></a>
<?php endforeach; ?>
</div>
<script src="assets/galeri.js" defer></script>
<?php include 'includes/footer.php'; ?>
