<?php
require_once 'includes/functions.php';
$lokasi = cek_lokasi($_REQUEST['lokasi'] ?? '') or exit(header('Location: pilih-lokasi.php'));
$unit = ambil_unit((int)($_REQUEST['unit'] ?? 0), $lokasi) or exit(header("Location: unit.php?lokasi=$lokasi"));
$kelas = cek_kelas($_REQUEST['kelas'] ?? '') or exit(header("Location: kelas.php?lokasi=$lokasi&unit={$unit['id']}"));
$items = saring_items(ambil_items($lokasi, $kelas), baca_pilihan($_REQUEST));   // hanya yang dicentang customer
$idPilih = id_item_terpilih($items);
$total = (int)$unit['harga'] + total_items($items);   // dihitung ulang di server
$minimal = min(DP_MINIMAL, $total);

// Wajib setuju S&K lebih dulu (dicek di server, jadi tidak bisa dilewati lewat URL)
$sk = $_SESSION['sk_ok'] ?? null;
$pilihSort = $idPilih; sort($pilihSort);
if (!$sk || $sk['lokasi'] !== $lokasi || $sk['unit'] !== (int)$unit['id'] || $sk['kelas'] !== $kelas
    || ($sk['pilih'] ?? null) !== $pilihSort          // persetujuan berlaku untuk pilihan perlengkapan yang sama persis
    || time() - (int)($sk['waktu'] ?? 0) > 7200) {      // dan kedaluwarsa setelah 2 jam
    header('Location: sk.php?' . query_pesan($lokasi, (int)$unit['id'], $kelas, $idPilih));
    exit;
}

$error = [];
$in = ['nama' => '', 'whatsapp' => '', 'email' => '', 'dp' => $minimal];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) exit('Sesi tidak valid. Muat ulang halaman.');
    if (!empty($_POST['website'])) exit('Permintaan ditolak.');          // kolom jebakan untuk bot; manusia tidak melihatnya
    $in['nama'] = trim($_POST['nama'] ?? '');
    $in['whatsapp'] = preg_replace('/[^0-9+]/', '', $_POST['whatsapp'] ?? '');
    $in['email'] = trim($_POST['email'] ?? '');
    $in['dp'] = (int)preg_replace('/\D/', '', $_POST['dp'] ?? '0');

    if ($in['nama'] === '') $error[] = 'Nama wajib diisi.';
    if (strlen($in['whatsapp']) < 9) $error[] = 'Nomor WhatsApp tidak valid.';
    if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $error[] = 'Format email salah.';
    if ($in['dp'] < $minimal) $error[] = 'DP minimal ' . rp($minimal) . '.';
    if ($in['dp'] > $total) $error[] = 'DP tidak boleh melebihi total ' . rp($total) . '.';

    $bukti = validasi_bukti($_FILES['bukti'] ?? null, $error);

    if (!$error) {
        if (!rate_limit('bayar', 5, 3600)) tolak_terlalu_sering();            // maks 5 pesanan valid per jam per alamat IP
        $namaFile = $bukti['nama'];
        if (!move_uploaded_file($bukti['tmp'], BUKTI_DIR . $namaFile)) throw new RuntimeException('Gagal menyimpan bukti transfer.');
        $kode = kode_pesanan();
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare('INSERT INTO pesanan (kode,nama,whatsapp,email,lokasi,unit_nama,unit_harga,kelas,total,dp,bukti)
                                VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$kode, $in['nama'], $in['whatsapp'], $in['email'] ?: null, $lokasi,
                         $unit['nama'], (int)$unit['harga'], $kelas, $total, $in['dp'], $namaFile]);
            $pid = (int)$pdo->lastInsertId();
            // simpan salinan rincian supaya tagihan tidak berubah walau harga barang diubah admin
            $si = $pdo->prepare('INSERT INTO pesanan_item (pesanan_id,nama,spesifikasi,harga,cari_sendiri) VALUES (?,?,?,?,?)');
            foreach ($items as $it) {
                $si->execute([$pid, $it['nama'], $it['spesifikasi'], (int)$it['harga'], (int)$it['cari_sendiri']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            @unlink(BUKTI_DIR . $namaFile);
            throw $e;
        }
        unset($_SESSION['sk_ok']);
        header('Location: sukses.php?kode=' . urlencode($kode));
        exit;
    }
}

$judul = 'Bayar DP';
$langkah = 5;
$kembali = 'sk.php?' . query_pesan($lokasi, (int)$unit['id'], $kelas, $idPilih);
include 'includes/header.php';
?>
<h1>Bayar DP</h1>
<div class="dua-kolom">
  <section>
    <div class="ringkasan">
      <p><?= e($unit['nama']) ?>, kelas <?= e(KELAS[$kelas]['nama']) ?></p>
      <p class="mini"><?= count($idPilih) ?> perlengkapan dipilih:
        <?= $idPilih ? e(implode(', ', array_column(array_filter($items, fn($i) => !$i['cari_sendiri']), 'nama'))) : 'tidak ada' ?></p>
      <p>Total <strong><?= rp($total) ?></strong></p>
    </div>
    <div class="rekening">
      <p>Transfer DP ke:</p>
      <p class="rek"><?= e(BANK_NAMA) ?> <?= e(BANK_NOREK) ?></p>
      <p>a.n. <?= e(BANK_ATAS) ?></p>
    </div>
  </section>

  <form method="post" enctype="multipart/form-data" class="form">
    <?php if ($error): ?>
      <div class="galat"><?php foreach ($error as $m) echo '<p>' . e($m) . '</p>'; ?></div>
    <?php endif; ?>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Jangan diisi <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <input type="hidden" name="lokasi" value="<?= e($lokasi) ?>">
    <input type="hidden" name="unit" value="<?= (int)$unit['id'] ?>">
    <input type="hidden" name="kelas" value="<?= e($kelas) ?>">
    <input type="hidden" name="sel" value="1">
    <?php foreach ($idPilih as $pid): ?><input type="hidden" name="pilih[]" value="<?= (int)$pid ?>"><?php endforeach; ?>

    <label>Nama lengkap <input name="nama" value="<?= e($in['nama']) ?>" required></label>
    <label>Nomor WhatsApp <input name="whatsapp" inputmode="tel" value="<?= e($in['whatsapp']) ?>" required></label>
    <label>Email (opsional) <input type="email" name="email" value="<?= e($in['email']) ?>"></label>
    <label>Jumlah DP (minimal <?= rp($minimal) ?>)
      <input name="dp" inputmode="numeric" value="<?= (int)$in['dp'] ?>" required></label>
    <div class="unggah" id="unggah">
      <span class="unggah-judul">Bukti transfer (JPG, PNG, PDF, maks 3 MB)</span>
      <input type="file" name="bukti" id="bukti" class="unggah-input" accept=".jpg,.jpeg,.png,.pdf" required>
      <label for="bukti" class="unggah-kotak" id="unggah-kotak">
        <span class="unggah-ikon" id="unggah-ikon" aria-hidden="true">+</span>
        <span class="unggah-isi">
          <strong id="unggah-teks">Pilih file bukti transfer</strong>
          <small id="unggah-info">Ketuk di sini untuk memilih gambar atau PDF</small>
        </span>
        <img id="unggah-thumb" class="unggah-thumb" alt="Pratinjau bukti transfer" hidden>
      </label>
      <p class="unggah-pesan" id="unggah-pesan" role="status" aria-live="polite"></p>
    </div>
    <button class="tombol" type="submit">Kirim bukti pembayaran</button>
  </form>
</div>
<script>
(function () {
  var input = document.getElementById('bukti');
  if (!input) return;
  var kotak = document.getElementById('unggah-kotak'), ikon = document.getElementById('unggah-ikon');
  var teks = document.getElementById('unggah-teks'), info = document.getElementById('unggah-info');
  var thumb = document.getElementById('unggah-thumb'), pesan = document.getElementById('unggah-pesan');
  var MAKS = 3 * 1024 * 1024, url = null;
  var awalTeks = teks.textContent, awalInfo = info.textContent;

  function ukuran(b) { return b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
  function reset() {
    if (url) { URL.revokeObjectURL(url); url = null; }
    kotak.className = 'unggah-kotak'; ikon.textContent = '+';
    teks.textContent = awalTeks; info.textContent = awalInfo; thumb.hidden = true; thumb.removeAttribute('src');
  }
  input.addEventListener('change', function () {
    reset(); pesan.textContent = '';
    var f = input.files && input.files[0];
    if (!f) return;
    var nama = f.name.toLowerCase();
    var bolehTipe = /\.(jpe?g|png|pdf)$/.test(nama);
    if (!bolehTipe || f.size > MAKS) {
      input.value = '';
      kotak.classList.add('galat-file'); ikon.textContent = '!';
      teks.textContent = bolehTipe ? 'File terlalu besar' : 'Format file tidak didukung';
      info.textContent = bolehTipe ? 'Maksimal 3 MB, file Anda ' + ukuran(f.size) : 'Gunakan JPG, PNG, atau PDF';
      pesan.textContent = 'Bukti belum terpilih. Silakan pilih file lain.';
      return;
    }
    kotak.classList.add('sudah'); ikon.textContent = '\u2713';
    teks.textContent = 'Bukti sudah dipilih';
    info.textContent = f.name + ' \u00b7 ' + ukuran(f.size) + ' \u00b7 ketuk untuk mengganti';
    if (/\.(jpe?g|png)$/.test(nama)) { url = URL.createObjectURL(f); thumb.src = url; thumb.hidden = false; }
    pesan.textContent = 'Bukti transfer sudah dipilih: ' + f.name;
  });
})();
</script>
<?php include 'includes/footer.php'; ?>
