<?php
require_once 'includes/functions.php';
$lokasi = cek_lokasi($_GET['lokasi'] ?? '') or exit(header('Location: pilih-lokasi.php'));
$unit = ambil_unit((int)($_GET['unit'] ?? 0), $lokasi) or exit(header("Location: unit.php?lokasi=$lokasi"));
$kelas = cek_kelas($_GET['kelas'] ?? '') or exit(header("Location: kelas.php?lokasi=$lokasi&unit={$unit['id']}"));

$semua = ambil_items($lokasi, $kelas);
$dipilih = saring_items($semua, baca_pilihan($_GET));   // tanpa parameter = semua tercentang
$idPilih = id_item_terpilih($dipilih);
$total = (int)$unit['harga'] + total_items($dipilih);
$ada_pilihan = false;   // ada barang yang boleh dicentang/dilepas customer
$jml_wajib = 0; $harga_wajib = 0;
foreach ($semua as $it) {
    if ($it['cari_sendiri']) continue;
    if (!empty($it['wajib'])) { $jml_wajib++; $harga_wajib += (int)$it['harga']; }
    else $ada_pilihan = true;
}

$judul = 'Rincian Biaya';
$langkah = 3;
$kembali = "kelas.php?lokasi=$lokasi&unit=" . (int)$unit['id'];
include 'includes/header.php';
?>
<h1>Pilih perlengkapan: <?= e($unit['nama']) ?>, kelas <?= e(KELAS[$kelas]['nama']) ?></h1>
<p class="sub">Centang perlengkapan yang Anda butuhkan. Total biaya ikut berubah sesuai pilihan Anda.</p>

<form method="get" action="sk.php" id="form-rincian">
  <input type="hidden" name="lokasi" value="<?= e($lokasi) ?>">
  <input type="hidden" name="unit" value="<?= (int)$unit['id'] ?>">
  <input type="hidden" name="kelas" value="<?= e($kelas) ?>">
  <input type="hidden" name="sel" value="1">

  <?php if ($ada_pilihan): ?>
  <div class="alat-pilih" id="alat-pilih" hidden>
    <button type="button" class="tombol kecil ghost" id="pilih-semua">Pilih semua</button>
    <button type="button" class="tombol kecil ghost" id="kosongkan">Kosongkan</button>
  </div>
  <?php endif; ?>

  <div class="tabel-bungkus">
  <table class="tabel tabel-pilih">
    <thead><tr><th class="sel">Pilih</th><th>Item</th><th>Spesifikasi</th><th class="kanan">Harga</th></tr></thead>
    <tbody>
      <tr class="wajib">
        <td class="sel"><input type="checkbox" checked disabled aria-label="<?= e($unit['nama']) ?> (wajib)"></td>
        <td><?= e($unit['nama']) ?> <span class="tag-wajib">wajib</span></td>
        <td><?= e($unit['deskripsi']) ?></td>
        <td class="kanan"><?= rp($unit['harga']) ?></td>
      </tr>
      <?php foreach ($semua as $it): $cek = in_array((int)$it['id'], $idPilih, true); ?>
      <?php if ($it['cari_sendiri']): ?>
      <tr class="cari">
        <td class="sel">&ndash;</td>
        <td><?= e($it['nama']) ?></td>
        <td><?= e($it['spesifikasi']) ?></td>
        <td class="kanan"><em>cari sendiri</em></td>
      </tr>
      <?php elseif (!empty($it['wajib'])): ?>
      <tr class="wajib">
        <td class="sel"><input type="checkbox" checked disabled aria-label="<?= e($it['nama']) ?> (wajib)"></td>
        <td><?= e($it['nama']) ?> <span class="tag-wajib">wajib</span></td>
        <td><?= e($it['spesifikasi']) ?></td>
        <td class="kanan"><?= rp($it['harga']) ?></td>
      </tr>
      <?php else: ?>
      <tr class="<?= $cek ? 'terpilih' : '' ?>">
        <td class="sel"><input type="checkbox" name="pilih[]" id="it<?= (int)$it['id'] ?>" value="<?= (int)$it['id'] ?>" data-harga="<?= (int)$it['harga'] ?>" <?= $cek ? 'checked' : '' ?>></td>
        <td><label for="it<?= (int)$it['id'] ?>"><?= e($it['nama']) ?></label></td>
        <td><label for="it<?= (int)$it['id'] ?>"><?= e($it['spesifikasi']) ?></label></td>
        <td class="kanan"><?= rp($it['harga']) ?></td>
      </tr>
      <?php endif; ?>
      <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">Total (<span id="jml"><?= count($idPilih) ?></span> perlengkapan dipilih)</th><th class="kanan" id="total"><?= rp($total) ?></th></tr></tfoot>
  </table>
  </div>

  <p class="catatan">DP minimal <?= rp(DP_MINIMAL) ?>. Langkah berikutnya: membaca Syarat &amp; Ketentuan, lalu bayar DP. Setelah DP dikonfirmasi admin, Anda otomatis masuk daftar antrian.</p>
  <div class="aksi">
    <a class="tombol ghost" href="kelas.php?lokasi=<?= e($lokasi) ?>&unit=<?= (int)$unit['id'] ?>">Ganti kelas</a>
    <button class="tombol" type="submit">Lanjut ke Syarat &amp; Ketentuan</button>
  </div>
</form>

<script>
(function () {
  var unit = <?= (int)$unit['harga'] + $harga_wajib ?>;   // unit + perlengkapan wajib (tidak bisa dilepas)
  var wajib = <?= $jml_wajib ?>;
  var boxes = document.querySelectorAll('input[name="pilih[]"]');
  var out = document.getElementById('total'), jml = document.getElementById('jml');
  function rp(x) { return 'Rp ' + String(x).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function hitung() {
    var t = unit, n = wajib;
    boxes.forEach(function (b) {
      if (b.checked) { t += parseInt(b.getAttribute('data-harga'), 10) || 0; n++; }
      b.closest('tr').classList.toggle('terpilih', b.checked);
    });
    out.textContent = rp(t); jml.textContent = n;
  }
  function setSemua(v) { boxes.forEach(function (b) { b.checked = v; }); hitung(); }
  boxes.forEach(function (b) { b.addEventListener('change', hitung); });
  var alat = document.getElementById('alat-pilih');
  if (alat) {
    alat.hidden = false;
    document.getElementById('pilih-semua').addEventListener('click', function () { setSemua(true); });
    document.getElementById('kosongkan').addEventListener('click', function () { setSemua(false); });
  }
  hitung();
})();
</script>
<?php include 'includes/footer.php'; ?>
