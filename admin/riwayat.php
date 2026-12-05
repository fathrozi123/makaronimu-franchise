<?php
require_once '../includes/functions.php';
butuh_admin();
$pdo = db();
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $s = $pdo->prepare('SELECT * FROM log_harga WHERE nama LIKE ? ORDER BY id DESC LIMIT 300');
    $s->execute(['%' . $q . '%']);
} else {
    $s = $pdo->query('SELECT * FROM log_harga ORDER BY id DESC LIMIT 300');
}
$rows = $s->fetchAll();
$label = ['tambah' => 'Ditambahkan', 'ubah_harga' => 'Harga diubah', 'ubah_data' => 'Data diubah',
          'nonaktifkan' => 'Dinonaktifkan', 'aktifkan' => 'Diaktifkan', 'hapus' => 'Dihapus'];

$judul = 'Riwayat Harga'; $root = '../'; $menu_admin = 'riwayat';
include '../includes/header.php';
?>
<h1>Riwayat perubahan</h1>
<p class="sub">300 catatan terbaru. Catatan tidak bisa diubah atau dihapus dari website.</p>
<form class="cari" method="get">
  <input name="q" placeholder="Cari nama barang, mis. iPhone" value="<?= e($q) ?>">
  <button class="tombol" type="submit">Cari</button>
</form>
<div class="tabel-bungkus">
<table class="tabel">
  <thead><tr><th>Waktu</th><th>Admin</th><th>Barang</th><th>Aksi</th><th>Perubahan</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="5">Belum ada catatan.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['created_at']) ?></td>
      <td><?= e($r['admin']) ?></td>
      <td><?= e($r['nama']) ?></td>
      <td><?= e($label[$r['aksi']] ?? $r['aksi']) ?></td>
      <td>
        <?php if ($r['aksi'] === 'ubah_harga'):
            $d = (int)$r['harga_baru'] - (int)$r['harga_lama']; ?>
          <?= rp($r['harga_lama']) ?> &rarr; <strong><?= rp($r['harga_baru']) ?></strong>
          <span class="<?= $d > 0 ? 'naik' : 'turun' ?>">(<?= $d > 0 ? 'naik ' : 'turun ' ?><?= rp(abs($d)) ?>)</span>
        <?php elseif ($r['aksi'] === 'tambah'): ?>
          Harga awal <?= rp($r['harga_baru']) ?>
        <?php else: ?>
          <?= e($r['keterangan']) ?>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php include '../includes/footer.php'; ?>
