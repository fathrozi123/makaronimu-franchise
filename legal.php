<?php
require_once 'includes/functions.php';
// DRAF: isi di bawah menjelaskan cara kerja situs saat ini. Mohon ditinjau (idealnya oleh ahli hukum) sebelum dipublikasikan.
$hal = ($_GET['hal'] ?? '') === 'privasi' ? 'privasi' : 'syarat';
$halaman = [
  'syarat' => ['Syarat & Ketentuan', [
    'Informasi di situs' => 'Harga, paket, dan perlengkapan yang tampil dapat berubah sewaktu-waktu. Perubahan harga tidak mengubah pesanan yang sudah dikirim.',
    'Pemesanan kemitraan' => 'Pemesanan dilakukan lewat alur di situs: pilih jenis kemitraan, unit, kelas, dan perlengkapan, baca Syarat & Ketentuan pemesanan, lalu bayar DP dan unggah bukti transfer. Pesanan masuk antrian setelah admin mengonfirmasi pembayaran.',
    'Pembayaran' => 'Transfer hanya ke rekening yang tertera di halaman pembayaran. ' . USAHA_NAMA . ' tidak bertanggung jawab atas transfer ke rekening lain.',
    'Kontak' => 'Pertanyaan tentang pembatalan, DP, atau kemitraan dapat disampaikan ke admin lewat halaman Contact.',
  ]],
  'privasi' => ['Kebijakan Privasi', [
    'Data yang kami kumpulkan' => 'Saat memesan: nama, nomor WhatsApp, email (opsional), dan bukti transfer. Situs juga memakai cookie sesi agar alur pemesanan berjalan.',
    'Kegunaan data' => 'Data dipakai untuk memeriksa pembayaran, mengelola antrian, membuat invoice, dan menghubungi Anda lewat WhatsApp. Data tidak dijual kepada pihak lain.',
    'Siapa yang bisa melihat' => 'Bukti transfer hanya bisa dibuka oleh admin yang sudah login. Daftar antrian publik hanya menampilkan nama yang disamarkan dan jenis pesanan.',
    'Hak Anda' => 'Untuk meminta koreksi atau penghapusan data, hubungi admin lewat halaman Contact dengan menyebutkan kode pesanan Anda.',
  ]],
];
[$judulHal, $pasal] = $halaman[$hal];
$judul_home = $judulHal . ' - ' . USAHA_NAMA;
$deskripsi = $judulHal . ' ' . USAHA_NAMA . '.';
$aktif = 'legal';
require 'includes/home_atas.php';
?>
<section class="halaman">
  <div class="wadah sempit prosa">
    <h1><?= e($judulHal) ?></h1>
    <?php foreach ($pasal as $jdl => $isi): ?><h2><?= e($jdl) ?></h2><p><?= e($isi) ?></p><?php endforeach; ?>
    <p class="catatan-kecil"><a href="legal.php?hal=<?= $hal === 'syarat' ? 'privasi' : 'syarat' ?>"><?= $hal === 'syarat' ? 'Baca Kebijakan Privasi' : 'Baca Syarat & Ketentuan' ?></a></p>
  </div>
</section>
<?php require 'includes/home_bawah.php'; ?>
