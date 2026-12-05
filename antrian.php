<?php
require_once 'includes/functions.php';
$judul = 'Daftar Antrian';
$kembali = 'index.php';
$kode = trim($_GET['kode'] ?? '');
$saya = null; $status_pesanan = null;
if ($kode !== '') {
    if (!rate_limit('cek-kode', 20, 600)) tolak_terlalu_sering();   // cegah tebak-tebakan kode pesanan
    $s = db()->prepare('SELECT p.status AS status_pesanan, a.no_urut, a.status AS status_antrian
                        FROM pesanan p LEFT JOIN antrian a ON a.pesanan_id = p.id WHERE p.kode = ?');
    $s->execute([$kode]);
    $saya = $s->fetch();
}
$rows = db()->query("SELECT a.no_urut, a.status, p.nama, p.unit_nama, p.kelas
                     FROM antrian a JOIN pesanan p ON p.id = a.pesanan_id ORDER BY a.no_urut")->fetchAll();
include 'includes/header.php';

function samar(string $n): string { $w = explode(' ', trim($n)); return $w[0] . (count($w) > 1 ? ' ' . mb_substr($w[1], 0, 1) . '.' : ''); }
?>
<h1>Daftar antrian</h1>
<form class="cari" method="get">
  <input name="kode" placeholder="Masukkan kode pesanan" value="<?= e($kode) ?>">
  <button class="tombol" type="submit">Cek</button>
</form>
<?php if ($kode !== ''): ?>
  <div class="ringkasan">
  <?php if (!$saya): ?>
    <p>Kode tidak ditemukan. Periksa kembali kode pesanan Anda.</p>
  <?php elseif ($saya['no_urut']): ?>
    <p>Nomor antrian Anda <strong class="kode">#<?= (int)$saya['no_urut'] ?></strong> (<?= e($saya['status_antrian']) ?>)</p>
  <?php elseif ($saya['status_pesanan'] === 'ditolak'): ?>
    <p>Pembayaran ditolak. Anda bisa <a href="unggah-ulang.php?kode=<?= urlencode($kode) ?>"><strong>mengirim ulang bukti transfer</strong></a> atau menghubungi admin.</p>
  <?php else: ?>
    <p>Pembayaran Anda masih menunggu konfirmasi admin.</p>
  <?php endif; ?>
  </div>
<?php endif; ?>

<div class="tabel-bungkus">
<table class="tabel">
  <thead><tr><th>No</th><th>Nama</th><th>Pesanan</th><th>Status</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="4">Belum ada antrian.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr class="<?= $saya && (int)$saya['no_urut'] === (int)$r['no_urut'] ? 'sorot' : '' ?>">
      <td>#<?= (int)$r['no_urut'] ?></td>
      <td><?= e(samar($r['nama'])) ?></td>
      <td><?= e($r['unit_nama']) ?>, <?= e(KELAS[$r['kelas']]['nama']) ?></td>
      <td><span class="lencana <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php include 'includes/footer.php'; ?>
