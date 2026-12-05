<?php
require_once '../includes/functions.php';
butuh_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) exit('Sesi tidak valid.');
    $id = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'konfirmasi') {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT status FROM pesanan WHERE id = ? FOR UPDATE');
        $s->execute([$id]);
        if (($s->fetchColumn()) === 'menunggu') {
            $pdo->prepare("UPDATE pesanan SET status='dikonfirmasi' WHERE id = ?")->execute([$id]);
            $no = (int)$pdo->query('SELECT COALESCE(MAX(no_urut),0)+1 FROM antrian FOR UPDATE')->fetchColumn();
            $pdo->prepare('INSERT INTO antrian (no_urut, pesanan_id) VALUES (?, ?)')->execute([$no, $id]);   // otomatis masuk antrian
        }
        $pdo->commit();
    } elseif ($aksi === 'tolak') {
        $pdo->prepare("UPDATE pesanan SET status='ditolak' WHERE id = ? AND status='menunggu'")->execute([$id]);
    } elseif ($aksi === 'hapus') {
        // Hapus pesanan permanen, apa pun statusnya (termasuk yang sudah selesai).
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT kode, bukti FROM pesanan WHERE id = ? FOR UPDATE');
        $s->execute([$id]);
        $p = $s->fetch();
        if ($p) {
            $n = $pdo->prepare('SELECT no_urut FROM antrian WHERE pesanan_id = ? FOR UPDATE');
            $n->execute([$id]);
            $noHapus = $n->fetchColumn();   // false kalau pesanan belum/tidak masuk antrian
            $pdo->prepare('DELETE FROM antrian WHERE pesanan_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM pesanan_item WHERE pesanan_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM pesanan WHERE id = ?')->execute([$id]);
            // Nomor antrian di bawahnya otomatis maju 1 (ORDER BY ASC supaya tidak bentrok dengan kunci UNIQUE no_urut)
            if ($noHapus !== false) {
                $pdo->prepare('UPDATE antrian SET no_urut = no_urut - 1 WHERE no_urut > ? ORDER BY no_urut ASC')->execute([(int)$noHapus]);
            }
        }
        $pdo->commit();
        if ($p) {
            // file bukti transfer ikut dihapus (setelah data berhasil terhapus)
            if (preg_match('/^[a-f0-9]{24}\.(jpg|png|pdf)$/', (string)$p['bukti'])) @unlink(BUKTI_DIR . $p['bukti']);
            flash('Pesanan ' . $p['kode'] . ' sudah dihapus.');
        }
    } elseif (in_array($aksi, ['diproses', 'selesai'], true)) {
        $pdo->prepare('UPDATE antrian SET status = ? WHERE pesanan_id = ?')->execute([$aksi, $id]);
    }
    header('Location: index.php'); exit;
}

$rows = $pdo->query("SELECT p.*, a.no_urut, a.status AS status_antrian
                     FROM pesanan p LEFT JOIN antrian a ON a.pesanan_id = p.id
                     ORDER BY (p.status='menunggu') DESC, p.created_at DESC")->fetchAll();
$judul = 'Pesanan Masuk'; $root = '../'; $menu_admin = 'pesanan';
include '../includes/header.php';

function tombol(int $id, string $aksi, string $label, string $kelas = '', string $konfirmasi = ''): string {
    return '<form method="post" class="inline"><input type="hidden" name="csrf" value="' . csrf_token() . '">'
         . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="aksi" value="' . $aksi . '">'
         . '<button class="tombol kecil ' . $kelas . '"'
         . ($konfirmasi !== '' ? ' onclick="return confirm(' . e(json_encode($konfirmasi)) . ')"' : '') . '>' . $label . '</button></form>';
}
?>
<h1>Pesanan masuk</h1>
<?php if ($f = flash()): ?><div class="notif"><?= e($f['teks']) ?></div><?php endif; ?>
<div class="tabel-bungkus">
<table class="tabel">
  <thead><tr><th>Kode</th><th>Pemesan</th><th>Pesanan</th><th class="kanan">DP / Total</th><th>Bukti / Invoice</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="7">Belum ada pesanan.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['kode']) ?><br><small><?= e($r['created_at']) ?></small></td>
      <td><?= e($r['nama']) ?><br><small><?= e($r['whatsapp']) ?></small></td>
      <td><?= e($r['unit_nama']) ?>, <?= e(KELAS[$r['kelas']]['nama']) ?></td>
      <td class="kanan"><?= rp($r['dp']) ?><br><small>dari <?= rp($r['total']) ?></small></td>
      <td><a href="bukti.php?f=<?= urlencode($r['bukti']) ?>" target="_blank" rel="noopener">Lihat bukti</a><br>
        <a class="tombol kecil unduh" href="invoice.php?id=<?= (int)$r['id'] ?>">Invoice PDF</a></td>
      <td>
        <span class="lencana <?= e($r['status']) ?>"><?= e($r['status']) ?></span>
        <?php if ($r['no_urut']): ?><br><small>Antrian #<?= (int)$r['no_urut'] ?> (<?= e($r['status_antrian']) ?>)</small><?php endif; ?>
      </td>
      <td class="aksi-sel">
        <?php if ($r['status'] === 'menunggu') {
            echo tombol($r['id'], 'konfirmasi', 'Konfirmasi'), tombol($r['id'], 'tolak', 'Tolak', 'ghost');
        } elseif ($r['status'] === 'dikonfirmasi') {
            if ($r['status_antrian'] === 'menunggu') echo tombol($r['id'], 'diproses', 'Proses');
            if ($r['status_antrian'] === 'diproses') echo tombol($r['id'], 'selesai', 'Selesai');
        }
        // Tombol hapus muncul di semua status, termasuk pesanan yang sudah selesai
        echo tombol($r['id'], 'hapus', 'Hapus', 'bahaya',
            'Hapus pesanan ' . $r['kode'] . ' atas nama ' . $r['nama'] . ' PERMANEN? Data pesanan, antrian, dan bukti transfer ikut terhapus dan tidak bisa dikembalikan.'); ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php include '../includes/footer.php'; ?>
