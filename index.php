<?php
require_once 'includes/functions.php';
$judul_home = USAHA_NAMA . ' - Makaroni Pedas Gurih Khas Nusantara';
$aktif = 'home';

// Data outlet contoh -> GANTI dengan data outlet asli
$outlet = [
    ['MAKARONIMU DOLOPO',      'MADIUN',    'MADIUN', 'Jl. Adil Makmur No.23, Krajan, Bangunsari, Kec. Dolopo, Kab. Madiun'],
    ['MAKARONIMU MADIUN',      'MADIUN',    'MADIUN',         'Jl. Taman Praja No. 80 - 50, Pandean, Kec. Taman, Kota Madiun'],
    ['MAKARONIMU PONOROGO',  'PONOROGO',   'PONOROGO',        'Jl. Pramuka No. 112, Ronowijayan, Kec. Siman, Kab. Ponorogo'],
    ['MAKARONIMU MAOSPATI',   'MAGETAN', 'MAGETAN',      'Jl. Barat, Kleco, Maospati, Kec. Maospati, Kab. Magetan'],
    ['MAKARONIMU CARUBAN',    'MADIUN',   'MADIUN',        'Jl. Agus Salim, Bangunsari, Kec. Mejayan, Kab. Madiun'],
    ['MAKARONIMU NGANJUK',  'NGANJUK',     'NGANJUK',          'Jl. Barito, Begadung Barat, Begadung, Kec. Nganjuk, Kab. Nganjuk'],
    ['MAKARONIMU BANDAR', 'KEDIRI', 'KEDIRI', 'Jl. KH Wachid Hasyim No.119, Bandar Lor, Kec. Mojoroto, Kota Kediri, Jawa Timur'],
    ['MAKARONIMU PARE',  'KEDIRI',     'KEDIRI',          'Jl. Brawijaya, Tulungrejo, Kec. Pare, Kab. Kediri'],
    ['MAKARONIMU TULUNGAGUNG', 'TULUNGAGUNG', 'TULUNGAGUNG', 'Jl mastrip tulungagung, Palem, Serut, Kec. Boyolangu, Kab. Tulungagung'],
    ['MAKARONIMU MOJOKERTO', 'MOJOKERTO', 'MOJOKERTO', 'Jl. Surodinawan No.75, Mergelo, Surodinawan, Kec. Prajurit Kulon, Kota Mojokerto'],
];
$kota_list = array_values(array_unique(array_column($outlet, 1)));
$wa_link = 'https://wa.me/' . KONTAK_WA;
$dp = 'Rp ' . number_format(DP_MINIMAL, 0, ',', '.');
$langkah = [
    ['sosmed',   'Konsultasi dengan Customer Service', 'Hubungi CS kami lewat WhatsApp untuk menanyakan program kemitraan, jenis unit, dan perlengkapan yang tersedia.'],
    ['orang',    'Dipandu Admin Franchise', 'CS meneruskan Anda ke Admin Franchise yang akan menjelaskan paket, kelas, dan rincian biaya secara lengkap.'],
    ['kalender', 'Penjadwalan Meeting', 'Tentukan hari dan jam meeting yang sesuai dengan waktu Anda bersama Admin Franchise.'],
    ['main',     'Meeting via Google Meet', 'Bertemu secara online untuk presentasi paket, tanya jawab, dan menyepakati kebutuhan usaha Anda.'],
    ['toko',     'Kustomisasi Paket & Bayar DP', 'Pilih type, unit, dan kelas perlengkapan di website, lalu bayar DP franchise (minimal ' . $dp . ') dan unggah bukti pembayaran.'],
    ['truk',     'Pengerjaan Offline Sesuai Antrian', 'Setelah DP dikonfirmasi, pesanan masuk antrian dan unit Anda dikerjakan sesuai urutan. Pantau posisi antrian kapan saja.'],
];
require 'includes/home_atas_beranda.php';
?>
<main>
<section class="bagian" id="tentang">
  <div class="tentang">
    <div class="tentang-foto">
      <img src="assets/img/makaroni-tentang.jpg" alt="Makaroni Makaronimu dalam kemasan cup">
      
    </div>
    <div>
      <p class="kecil-merah">Kenali kami lebih dekat</p>
      <h2>Tentang <?= e(USAHA_NAMA) ?></h2>
      <p class="isi"> <?= e(USAHA_NAMA) ?> merupakan UMKM yang bergerak di bidang penjualan makanan ringan, seperti makaroni pipa, keripik kaca, mie lidi, dan basreng. Makaronimu berkomitmen menyediakan berbagai pilihan camilan bagi pelanggan dengan terus mengembangkan strategi penjualan dan inovasi produk.</p>
      <div class="keunggulan">
        <article><i><?= ikon('keranjang') ?></i><h3>Pilihan Produk Beragam</h3><p>Menyediakan Aneka Camilan, mulai dari Makaroni Pipa, Makaroni Spiral, Basreng Stick,Mie Crispy, Kripik Kaca, Sebring, Usus Crispy, Mie Lidi, Kulit Ayam, Serta Variant MIX yang seru.</p></article>
        <article><i><?= ikon('bintang') ?></i><h3>Aneka Variant Rasa</h3><p>Hadir dengan pilihan rasa yang beragam, manis,pedas dan pedas daun jeruk, untuk melengkapi selera pelanggan.</p></article>
        <article><i><?= ikon('daun') ?></i><h3>Camilan Untuk Berbagai Moment</h3><p>Dari Pilihan yang cocok dinikmati saat bersantai, berkumpul bersama teman - teman, maupun menemani aktifitas sehari-hari.</p></article>
        <article><i><?= ikon('hati') ?></i><h3>Mengutamakan Pelanggan</h3><p>Berkomitmen memberikan pengalaman berbelanja yang nyaman melalui pilihan produk yang beragam dan pelayanan yang ramah.</p></article>
      </div>
    </div>
  </div>
</section>

<section class="bagian langkah-franchise" id="kemitraan">
  <div class="judul-tengah">
    <p class="kecil-merah">Alur Kemitraan</p>
    <h2>Langkah Menjadi Mitra Franchise <?= e(USAHA_NAMA) ?></h2>
    <p class="sub">Enam tahap yang jelas dan transparan, dari konsultasi pertama hingga unit usaha Anda siap berjualan.</p>
  </div>
  <ol class="langkah-daftar">
    <?php foreach ($langkah as $i => [$ik, $judul, $isi]): ?>
    <li>
      <span class="no"><?= $i + 1 ?></span>
      <i><?= ikon($ik) ?></i>
      <h3><?= e($judul) ?></h3>
      <p><?= e($isi) ?></p>
    </li>
    <?php endforeach; ?>
  </ol>
  <div class="langkah-aksi">
    <a class="tbl isi" href="<?= e($wa_link) ?>" target="_blank" rel="noopener"><?= ikon('wa') ?> Mulai Konsultasi via WhatsApp</a>
    <a class="tbl garis" href="pilih-lokasi.php"><?= ikon('toko') ?> Lihat Paket &amp; Pesan Unit</a>
  </div>
</section>

<section class="bagian outlet" id="outlet">
  <p class="kecil-merah">Cari &amp; Kunjungi</p>
  <h2>Jaringan Outlet Franchise <?= e(USAHA_NAMA) ?></h2>
  <p class="sub">Temukan outlet terdekat di kota Anda atau bergabung menjadi mitra sukses kami. Lebih dari 50 titik siap menyajikan kenikmatan hangat setiap hari.</p>
  <div class="kota" role="group" aria-label="Filter kota">
    <button type="button" data-kota="semua" aria-pressed="true">Semua Kota</button>
    <?php foreach ($kota_list as $k): ?>
      <button type="button" data-kota="<?= e($k) ?>" aria-pressed="false"><?= e($k) ?></button>
    <?php endforeach; ?>
  </div>
  <div class="kisi-outlet">
    <?php foreach ($outlet as [$nama, $kota, $wilayah, $alamat]): ?>
    <article class="kartu-outlet" data-kota="<?= e($kota) ?>">
      <div class="outlet-baris">
        <span class="buka"><?= ikon('kalender') ?> Buka - 08:00 - 21:45</span>
      </div>
      <h3><?= e($nama) ?></h3>
      <p class="kt"><?= e($wilayah) ?></p>
      <p class="alamat"><?= ikon('pin') ?> <?= e($alamat) ?></p>
      <div class="outlet-aksi">
        <a class="peta" href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($nama . ' ' . $alamat) ?>" target="_blank" rel="noopener"><?= ikon('peta') ?> Lihat di Google Maps</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

</main>
<?php require 'includes/home_bawah_beranda.php'; ?>
