<?php
require_once '../includes/functions.php';
butuh_admin();
$pdo = db();
const LOKASI = ['outdoor' => 'Outdoor', 'indoor' => 'Indoor'];

function label_item(array $r): string { return $r['nama'] . ' (' . $r['lokasi'] . '/' . $r['kelas'] . ')'; }
function label_unit(array $r): string { return $r['nama'] . ' (' . $r['lokasi'] . ')'; }

function teks_valid($s, int $maks, bool $wajib = true): string {
    $s = trim((string)$s);
    if ($wajib && $s === '') throw new RuntimeException('Nama dan spesifikasi wajib diisi.');
    if (mb_strlen($s) > $maks) throw new RuntimeException("Teks terlalu panjang (maksimal $maks huruf).");
    return $s;
}
function harga_valid($v): int {
    $h = angka_dari($v);
    if ($h === null) throw new RuntimeException('Harga harus berupa angka saja (tanpa huruf atau tanda minus).');
    return $h;
}
function baris_kunci(PDO $pdo, string $tabel, int $id): array {   // $tabel hanya 'unit' / 'item' dari kode ini
    $s = $pdo->prepare("SELECT * FROM $tabel WHERE id = ? FOR UPDATE");
    $s->execute([$id]);
    return $s->fetch() ?: throw new RuntimeException('Data tidak ditemukan.');
}

/* ================= PROSES FORM ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {   // melebihi post_max_size: PHP mengosongkan $_POST
        flash('Ukuran total unggahan terlalu besar. Unggah lebih sedikit foto sekaligus (maksimal 3 MB per foto).', 'galat');
        header('Location: harga.php'); exit;
    }
    if (!csrf_cek()) exit('Sesi tidak valid. Muat ulang halaman.');
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $anchor = '';
    try {
        $pdo->beginTransaction();

        if ($aksi === 'simpan_unit') {
            $nama = teks_valid($_POST['nama'] ?? '', 100);
            $desk = teks_valid($_POST['deskripsi'] ?? '', 255, false);
            $harga = harga_valid($_POST['harga'] ?? '');
            $lama = baris_kunci($pdo, 'unit', $id);
            $pdo->prepare('UPDATE unit SET nama=?, deskripsi=?, harga=? WHERE id=?')->execute([$nama, $desk, $harga, $id]);
            if ((int)$lama['harga'] !== $harga)
                catat_log('unit', $id, $nama . ' (' . $lama['lokasi'] . ')', 'ubah_harga', (int)$lama['harga'], $harga);
            if ($lama['nama'] !== $nama || $lama['deskripsi'] !== $desk)
                catat_log('unit', $id, $nama . ' (' . $lama['lokasi'] . ')', 'ubah_data', null, null, 'Nama atau deskripsi diubah (sebelumnya: ' . $lama['nama'] . ')');
            flash("Unit \"$nama\" disimpan.");
            $anchor = "u$id";

        } elseif ($aksi === 'simpan_item') {
            $nama = teks_valid($_POST['nama'] ?? '', 100);
            $spek = teks_valid($_POST['spesifikasi'] ?? '', 255);
            $wajib = isset($_POST['wajib']) ? 1 : 0;
            $harga = harga_valid($_POST['harga'] ?? '');
            $lama = baris_kunci($pdo, 'item', $id);
            // opsi lama "cari sendiri" sudah diganti "wajib": barang lama yang disimpan ulang menjadi barang berharga biasa
            $pdo->prepare('UPDATE item SET nama=?, spesifikasi=?, harga=?, wajib=?, cari_sendiri=0 WHERE id=?')->execute([$nama, $spek, $harga, $wajib, $id]);
            $baru = $lama; $baru['nama'] = $nama;
            if ((int)$lama['harga'] !== $harga)
                catat_log('item', $id, label_item($baru), 'ubah_harga', (int)$lama['harga'], $harga);
            $ket = [];
            if ($lama['nama'] !== $nama) $ket[] = 'Nama: ' . $lama['nama'] . ' -> ' . $nama;
            if ($lama['spesifikasi'] !== $spek) $ket[] = 'Spesifikasi: ' . $lama['spesifikasi'] . ' -> ' . $spek;
            if ((int)($lama['wajib'] ?? 0) !== $wajib) $ket[] = $wajib ? 'Diubah jadi "wajib"' : 'Tidak lagi "wajib"';
            if ((int)$lama['cari_sendiri'] === 1) $ket[] = 'Status "cari sendiri" dihapus';
            if ($ket) catat_log('item', $id, label_item($baru), 'ubah_data', null, null, implode('; ', $ket));
            flash("Barang \"$nama\" disimpan.");
            $anchor = "i$id";

        } elseif ($aksi === 'tambah_foto') {
            $r = baris_kunci($pdo, 'unit', $id);
            $galat = [];
            $n = tambah_foto_unit($id, $_FILES['foto'] ?? null, $galat);
            if ($n) catat_log('unit', $id, label_unit($r), 'ubah_data', null, null, "Menambah $n foto contoh");
            flash(trim(($n ? "$n foto ditambahkan ke \"{$r['nama']}\". " : '') . implode(' ', $galat)), $galat ? 'galat' : 'ok');
            $_SESSION['foto_buka'] = $id;
            $anchor = "f$id";

        } elseif ($aksi === 'hapus_foto') {
            $r = baris_kunci($pdo, 'unit', $id);
            if (!hapus_foto_unit($id, (string)($_POST['file'] ?? ''))) throw new RuntimeException('Foto tidak ditemukan.');
            catat_log('unit', $id, label_unit($r), 'ubah_data', null, null, 'Menghapus 1 foto contoh');
            flash(foto_khusus_unit($id) ? 'Foto dihapus.' : 'Foto dihapus. Unit ini kembali memakai foto contoh bersama.');
            $_SESSION['foto_buka'] = $id;
            $anchor = "f$id";

        } elseif ($aksi === 'toggle_unit' || $aksi === 'toggle_item') {
            $tabel = $aksi === 'toggle_unit' ? 'unit' : 'item';
            $r = baris_kunci($pdo, $tabel, $id);
            $baru = $r['aktif'] ? 0 : 1;
            if ($tabel === 'unit' && !$baru) {
                $s = $pdo->prepare('SELECT COUNT(*) FROM unit WHERE lokasi = ? AND aktif = 1 AND id <> ?');
                $s->execute([$r['lokasi'], $id]);
                if ((int)$s->fetchColumn() === 0)
                    throw new RuntimeException('Tidak bisa menonaktifkan unit terakhir di ' . $r['lokasi'] . '. Tambahkan unit lain dulu.');
            }
            $pdo->prepare("UPDATE $tabel SET aktif = ? WHERE id = ?")->execute([$baru, $id]);
            catat_log($tabel, $id, $tabel === 'unit' ? label_unit($r) : label_item($r), $baru ? 'aktifkan' : 'nonaktifkan',
                      null, null, 'Harga saat itu: ' . rp($r['harga']));
            flash('"' . $r['nama'] . '" ' . ($baru ? 'diaktifkan kembali dan tampil lagi untuk customer.' : 'dinonaktifkan dan tidak tampil untuk customer.'));
            $anchor = ($tabel === 'unit' ? 'u' : 'i') . $id;

        } elseif ($aksi === 'hapus_unit' || $aksi === 'hapus_item') {
            $tabel = $aksi === 'hapus_unit' ? 'unit' : 'item';
            $r = baris_kunci($pdo, $tabel, $id);
            if ($tabel === 'unit' && $r['aktif']) {
                $s = $pdo->prepare('SELECT COUNT(*) FROM unit WHERE lokasi = ? AND aktif = 1 AND id <> ?');
                $s->execute([$r['lokasi'], $id]);
                if ((int)$s->fetchColumn() === 0)
                    throw new RuntimeException('Tidak bisa menghapus unit aktif terakhir di ' . $r['lokasi'] . '. Tambahkan unit lain dulu.');
            }
            $pdo->prepare("DELETE FROM $tabel WHERE id = ?")->execute([$id]);
            if ($tabel === 'unit') hapus_semua_foto_unit($id);
            catat_log($tabel, $id, $tabel === 'unit' ? label_unit($r) : label_item($r), 'hapus', null, null, 'Harga saat dihapus: ' . rp($r['harga']));
            flash('"' . $r['nama'] . '" dihapus. Pesanan yang sudah masuk tidak terpengaruh.');
            $anchor = $tabel === 'unit' ? 'sec-' . $r['lokasi'] : 'sec-' . $r['lokasi'] . '-' . $r['kelas'];

        } elseif ($aksi === 'tambah_unit') {
            $lok = $_POST['lokasi'] ?? '';
            if (!isset(LOKASI[$lok])) throw new RuntimeException('Lokasi tidak valid.');
            $nama = teks_valid($_POST['nama'] ?? '', 100);
            $desk = teks_valid($_POST['deskripsi'] ?? '', 255, false);
            $harga = harga_valid($_POST['harga'] ?? '');
            $pdo->prepare('INSERT INTO unit (lokasi, nama, deskripsi, harga) VALUES (?,?,?,?)')->execute([$lok, $nama, $desk, $harga]);
            $nid = (int)$pdo->lastInsertId();
            catat_log('unit', $nid, "$nama ($lok)", 'tambah', null, $harga);
            flash("Unit \"$nama\" ditambahkan.");
            $anchor = "u$nid";

        } elseif ($aksi === 'tambah_item') {
            $lok = $_POST['lokasi'] ?? '';
            $kls = $_POST['kelas'] ?? '';
            if (!isset(LOKASI[$lok]) || !isset(KELAS[$kls])) throw new RuntimeException('Lokasi atau kelas tidak valid.');
            $nama = teks_valid($_POST['nama'] ?? '', 100);
            $spek = teks_valid($_POST['spesifikasi'] ?? '', 255);
            $wajib = isset($_POST['wajib']) ? 1 : 0;
            $harga = harga_valid($_POST['harga'] ?? '');
            $pdo->prepare('INSERT INTO item (lokasi, kelas, nama, spesifikasi, harga, wajib) VALUES (?,?,?,?,?,?)')
                ->execute([$lok, $kls, $nama, $spek, $harga, $wajib]);
            $nid = (int)$pdo->lastInsertId();
            catat_log('item', $nid, "$nama ($lok/$kls)", 'tambah', null, $harga);
            flash("Barang \"$nama\" ditambahkan ke $lok / $kls.");
            $anchor = "i$nid";

        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }
        $pdo->commit();
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($e->getMessage(), 'galat');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('Terjadi kesalahan database. Pastikan migrasi.sql sudah di-import.', 'galat');
    }
    header('Location: harga.php' . ($anchor ? "#$anchor" : ''));
    exit;
}

/* ================= DATA TAMPILAN ================= */
$unit_per = []; $item_per = [];
foreach ($pdo->query('SELECT * FROM unit ORDER BY lokasi, aktif DESC, harga')->fetchAll() as $u) $unit_per[$u['lokasi']][] = $u;
foreach ($pdo->query("SELECT * FROM item ORDER BY lokasi, FIELD(kelas,'biasa','sedang','tinggi'), aktif DESC, id")->fetchAll() as $i)
    $item_per[$i['lokasi']][$i['kelas']][] = $i;

$foto_buka = (int)($_SESSION['foto_buka'] ?? 0);   // panel foto yang barusan diubah tetap terbuka
unset($_SESSION['foto_buka']);

function f_awal(int $id): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '"><input type="hidden" name="id" value="' . $id . '">';
}
function baris_unit(array $u): void { $id = (int)$u['id']; ?>
<form method="post" class="baris-edit<?= $u['aktif'] ? '' : ' nonaktif' ?>" id="u<?= $id ?>">
  <?= f_awal($id) ?>
  <label>Nama <input type="text" name="nama" value="<?= e($u['nama']) ?>" required maxlength="100"></label>
  <label>Deskripsi <input type="text" name="deskripsi" value="<?= e($u['deskripsi']) ?>" maxlength="255"></label>
  <label>Harga (Rp) <input type="text" name="harga" value="<?= (int)$u['harga'] ?>" inputmode="numeric" required></label>
  <div class="f-aksi">
    <button class="tombol kecil" name="aksi" value="simpan_unit">Simpan</button>
    <button class="tombol kecil ghost" name="aksi" value="toggle_unit" formnovalidate
      onclick="return confirm('<?= $u['aktif'] ? 'Nonaktifkan unit ini? Tidak akan tampil untuk customer, riwayat tetap tersimpan.' : 'Aktifkan kembali unit ini?' ?>')"><?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
    <button class="tombol kecil bahaya" name="aksi" value="hapus_unit" formnovalidate
      onclick="return confirm('Hapus unit ini PERMANEN? Pesanan yang sudah masuk tidak terpengaruh. Kalau hanya ingin menyembunyikan, pilih Nonaktifkan.')">Hapus</button>
    <?php if (!$u['aktif']): ?><span class="lencana ditolak">Nonaktif</span><?php endif; ?>
  </div>
</form>
<?php }
function foto_admin(array $u): void {
    global $foto_buka;
    $id = (int)$u['id'];
    $khusus = foto_khusus_unit($id);
    $bersama = count(foto_dari_folder('assets/img/contoh')); ?>
<details class="tambah-baris foto-admin" id="f<?= $id ?>"<?= $foto_buka === $id ? ' open' : '' ?>>
  <summary>Contoh gambar &ndash; <?= $khusus ? count($khusus) . ' foto' : 'memakai foto contoh bersama' ?></summary>
  <div class="baris-edit tambah-isi foto-isi">
    <?php if (!$khusus): ?>
      <p class="catatan">Unit ini sedang memakai <?= $bersama ?> foto contoh bersama (folder <code>assets/img/contoh</code>). Unggah foto di bawah untuk menggantinya dengan foto milik unit ini.</p>
    <?php else: ?>
      <div class="foto-kisi">
      <?php foreach ($khusus as $f): ?>
        <form method="post" class="foto-kartu">
          <?= f_awal($id) ?>
          <input type="hidden" name="file" value="<?= e($f['file']) ?>">
          <img src="../<?= e($f['src']) ?>" alt="<?= e($u['nama'] . ' - ' . $f['ket']) ?>" loading="lazy">
          <button class="tombol kecil bahaya" name="aksi" value="hapus_foto"
            onclick="return confirm('<?= count($khusus) === 1 ? 'Ini foto terakhir. Setelah dihapus, unit kembali memakai foto contoh bersama. Hapus?' : 'Hapus foto ini?' ?>')">Hapus</button>
        </form>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="foto-unggah">
      <?= f_awal($id) ?>
      <label>Tambah foto
        <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required>
      </label>
      <button class="tombol kecil" name="aksi" value="tambah_foto">Unggah</button>
      <span class="catatan">JPG, PNG, atau WebP, maksimal 3 MB per foto, hingga <?= FOTO_MAKS_PER_UNIT ?> foto per unit.</span>
    </form>
    <p class="catatan"><a href="../galeri.php?lokasi=<?= e($u['lokasi']) ?>&amp;unit=<?= $id ?>" target="_blank" rel="noopener">Lihat galeri seperti yang dilihat customer</a></p>
  </div>
</details>
<?php }
function baris_item(array $i): void { $id = (int)$i['id']; ?>
<form method="post" class="baris-edit item<?= $i['aktif'] ? '' : ' nonaktif' ?>" id="i<?= $id ?>">
  <?= f_awal($id) ?>
  <label>Nama <input type="text" name="nama" value="<?= e($i['nama']) ?>" required maxlength="100"></label>
  <label>Spesifikasi <input type="text" name="spesifikasi" value="<?= e($i['spesifikasi']) ?>" required maxlength="255"></label>
  <label>Harga (Rp) <input type="text" name="harga" value="<?= (int)$i['harga'] ?>" inputmode="numeric" required></label>
  <label class="cek" title="Kalau dicentang, customer tidak bisa melepas perlengkapan ini"><input type="checkbox" name="wajib" value="1" <?= !empty($i['wajib']) ? 'checked' : '' ?>> Wajib</label>
  <div class="f-aksi">
    <button class="tombol kecil" name="aksi" value="simpan_item">Simpan</button>
    <button class="tombol kecil ghost" name="aksi" value="toggle_item" formnovalidate
      onclick="return confirm('<?= $i['aktif'] ? 'Nonaktifkan barang ini? Tidak akan tampil untuk customer, riwayat tetap tersimpan.' : 'Aktifkan kembali barang ini?' ?>')"><?= $i['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
    <button class="tombol kecil bahaya" name="aksi" value="hapus_item" formnovalidate
      onclick="return confirm('Hapus barang ini PERMANEN? Pesanan yang sudah masuk tidak terpengaruh. Kalau hanya ingin menyembunyikan, pilih Nonaktifkan.')">Hapus</button>
    <?php if (!$i['aktif']): ?><span class="lencana ditolak">Nonaktif</span><?php endif; ?>
  </div>
</form>
<?php }

$judul = 'Harga & Barang'; $root = '../'; $menu_admin = 'harga';
include '../includes/header.php';
?>
<h1>Harga &amp; barang</h1>
<div class="info">
  Perubahan harga hanya berlaku untuk <strong>pesanan baru</strong>. Pesanan dan antrian yang sudah masuk tetap memakai harga saat mereka memesan.
  Setiap perubahan tercatat di <a href="riwayat.php">Riwayat Harga</a>. <strong>Nonaktifkan</strong> hanya menyembunyikan barang dari customer (bisa diaktifkan lagi), sedangkan <strong>Hapus</strong> menghilangkannya permanen. Tagihan pesanan yang sudah masuk tidak ikut berubah.
  Perlengkapan yang dicentang <strong>Wajib</strong> otomatis tercentang dan tidak bisa dilepas customer.
</div>
<?php if ($f = flash()): ?><div class="notif <?= $f['tipe'] === 'galat' ? 'galat' : '' ?>"><?= e($f['teks']) ?></div><?php endif; ?>

<?php foreach (LOKASI as $lok => $lok_nama): $namaUnit = $lok === 'outdoor' ? 'kontainer' : 'meja ruko'; ?>
  <section class="blok-lokasi">
    <h2 class="judul-blok"><?= e($lok_nama) ?></h2>

    <div id="sec-<?= $lok ?>">
      <h3><?= $lok === 'outdoor' ? 'Kontainer' : 'Meja ruko' ?></h3>
      <?php foreach ($unit_per[$lok] ?? [] as $u) { baris_unit($u); foto_admin($u); } ?>
      <details class="tambah-baris">
        <summary>+ Tambah <?= e($namaUnit) ?></summary>
        <form method="post" class="baris-edit tambah-isi">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="lokasi" value="<?= e($lok) ?>">
          <label>Nama <input type="text" name="nama" required maxlength="100" placeholder="mis. <?= $lok === 'outdoor' ? 'Kontainer 40 ft' : 'Meja Ruko Sedang' ?>"></label>
          <label>Deskripsi <input type="text" name="deskripsi" maxlength="255"></label>
          <label>Harga (Rp) <input type="text" name="harga" inputmode="numeric" required></label>
          <div class="f-aksi"><button class="tombol kecil" name="aksi" value="tambah_unit">Simpan <?= e($namaUnit) ?> baru</button></div>
        </form>
      </details>
    </div>

    <?php foreach (KELAS as $kk => $kd):
        $daftar = $item_per[$lok][$kk] ?? [];
        $sub = 0; foreach ($daftar as $it) if ($it['aktif']) $sub += (int)$it['harga']; ?>
      <div id="sec-<?= $lok ?>-<?= $kk ?>">
        <h3>Perlengkapan kelas <?= e($kd['nama']) ?> <small class="subtotal">subtotal aktif <?= rp($sub) ?></small></h3>
        <?php foreach ($daftar as $it) baris_item($it); ?>
        <?php if (!$daftar): ?><p class="catatan">Belum ada barang di kelas ini.</p><?php endif; ?>
        <details class="tambah-baris">
          <summary>+ Tambah perlengkapan</summary>
          <form method="post" class="baris-edit item tambah-isi">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="lokasi" value="<?= e($lok) ?>">
            <input type="hidden" name="kelas" value="<?= e($kk) ?>">
            <label>Nama <input type="text" name="nama" required maxlength="100" placeholder="mis. Speaker"></label>
            <label>Spesifikasi <input type="text" name="spesifikasi" required maxlength="255"></label>
            <label>Harga (Rp) <input type="text" name="harga" inputmode="numeric" required></label>
            <label class="cek" title="Kalau dicentang, customer tidak bisa melepas perlengkapan ini"><input type="checkbox" name="wajib" value="1"> Wajib</label>
            <div class="f-aksi"><button class="tombol kecil" name="aksi" value="tambah_item">Simpan barang baru</button></div>
          </form>
        </details>
      </div>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
<?php include '../includes/footer.php'; ?>
