<?php
require_once 'includes/functions.php';
$lokasi = cek_lokasi($_REQUEST['lokasi'] ?? '') or exit(header('Location: pilih-lokasi.php'));
$unit = ambil_unit((int)($_REQUEST['unit'] ?? 0), $lokasi) or exit(header("Location: unit.php?lokasi=$lokasi"));
$kelas = cek_kelas($_REQUEST['kelas'] ?? '') or exit(header("Location: kelas.php?lokasi=$lokasi&unit={$unit['id']}"));
$items = saring_items(ambil_items($lokasi, $kelas), baca_pilihan($_REQUEST));   // hanya yang dicentang customer
$idPilih = id_item_terpilih($items);
$total = (int)$unit['harga'] + total_items($items);   // dihitung ulang di server
$minimal = min(DP_MINIMAL, $total);
$query = query_pesan($lokasi, (int)$unit['id'], $kelas, $idPilih);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) exit('Sesi tidak valid. Muat ulang halaman.');
    if (empty($_POST['setuju'])) {
        $error = 'Centang kotak persetujuan untuk melanjutkan ke pembayaran DP.';
    } else {
        $pilihSort = $idPilih; sort($pilihSort);
        $_SESSION['sk_ok'] = ['lokasi' => $lokasi, 'unit' => (int)$unit['id'], 'kelas' => $kelas, 'pilih' => $pilihSort, 'waktu' => time()];
        header('Location: bayar.php?' . $query);
        exit;
    }
}

// Isi S&K. Ubah teks di sini sesuai kebijakan usaha.
$syarat = [
    'Data pemesan' => 'Nama dan nomor WhatsApp yang Anda isi harus benar dan aktif, karena admin menghubungi Anda lewat nomor tersebut untuk konfirmasi dan pemanggilan antrian.',
    'Harga dan perlengkapan' => 'Total biaya mengikuti rincian yang Anda pilih saat pesanan dikirim. Perubahan harga setelah pesanan dikirim tidak mengubah pesanan Anda. Perlengkapan bertanda wajib selalu ikut dalam total, sedangkan barang bertanda "cari sendiri" disiapkan oleh pemesan dan tidak termasuk biaya.',
    'Pembayaran DP' => 'DP minimal ' . rp($minimal) . ' dan tidak boleh melebihi total biaya. Transfer hanya ke rekening yang tertera di halaman pembayaran, lalu unggah bukti transfer yang jelas dan terbaca (JPG, PNG, atau PDF, maksimal 3 MB).',
    'Konfirmasi dan antrian' => 'Admin memeriksa bukti transfer Anda. Anda masuk daftar antrian setelah DP dikonfirmasi. Bukti yang tidak sesuai atau tidak terbaca dapat ditolak dan perlu dikirim ulang.',
    'Pelunasan' => 'Sisa pembayaran dilunasi setelah antrian Anda dipanggil.',
    'Pembatalan' => 'Pembatalan pesanan dan hal terkait DP dibicarakan langsung dengan admin melalui kontak yang tersedia.',
    'Kode pesanan' => 'Simpan kode pesanan yang muncul setelah pembayaran terkirim. Kode dipakai untuk mengecek posisi antrian Anda.',
];

$judul = 'Syarat & Ketentuan';
$langkah = 4;
$kembali = 'rincian.php?' . $query;
include 'includes/header.php';
?>
<h1>Syarat &amp; Ketentuan</h1>
<p class="sub">Baca dulu sebelum membayar DP. Dengan melanjutkan, Anda menyatakan telah membaca dan menyetujui ketentuan di bawah.</p>

<div class="dua-kolom">
  <section>
    <div class="ringkasan">
      <p><?= e($unit['nama']) ?>, kelas <?= e(KELAS[$kelas]['nama']) ?></p>
      <p class="mini"><?= count($idPilih) ?> perlengkapan dipilih</p>
      <p>Total <strong><?= rp($total) ?></strong></p>
      <p class="mini">DP minimal <?= rp($minimal) ?></p>
    </div>
    <p class="catatan">Ada yang kurang jelas? Tanyakan dulu ke admin:
      <a href="https://wa.me/<?= e(KONTAK_WA) ?>" target="_blank" rel="noopener">WhatsApp admin</a></p>
  </section>

  <form method="post" class="form sk-form" id="form-sk">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="lokasi" value="<?= e($lokasi) ?>">
    <input type="hidden" name="unit" value="<?= (int)$unit['id'] ?>">
    <input type="hidden" name="kelas" value="<?= e($kelas) ?>">
    <input type="hidden" name="sel" value="1">
    <?php foreach ($idPilih as $pid): ?><input type="hidden" name="pilih[]" value="<?= (int)$pid ?>"><?php endforeach; ?>

    <div class="sk-kotak" tabindex="0" aria-label="Isi Syarat dan Ketentuan">
      <ol class="sk-daftar">
        <?php foreach ($syarat as $judulPasal => $isi): ?>
        <li><h2><?= e($judulPasal) ?></h2><p><?= e($isi) ?></p></li>
        <?php endforeach; ?>
      </ol>
    </div>

    <?php if ($error): ?><div class="galat"><p><?= e($error) ?></p></div><?php endif; ?>

    <label class="sk-setuju" for="setuju">
      <input type="checkbox" name="setuju" id="setuju" value="1">
      <span>Saya sudah membaca dan menyetujui Syarat &amp; Ketentuan di atas.</span>
    </label>

    <div class="aksi">
      <a class="tombol ghost" href="<?= e($kembali) ?>">Ubah rincian</a>
      <button class="tombol" type="submit" id="lanjut">Setuju &amp; lanjut bayar DP</button>
    </div>
  </form>
</div>

<script>
(function () {
  var cek = document.getElementById('setuju'), btn = document.getElementById('lanjut');
  function atur() { btn.disabled = !cek.checked; }
  cek.addEventListener('change', atur);
  atur();
})();
</script>
<?php include 'includes/footer.php'; ?>
