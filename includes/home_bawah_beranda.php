<?php
$wa_tampil = '+' . substr(KONTAK_WA, 0, 2) . ' ' . substr(KONTAK_WA, 2, 3) . '-' . substr(KONTAK_WA, 5, 4) . '-' . substr(KONTAK_WA, 9);
?>
<footer class="home-bawah">
  <div class="foot-kisi">
    <div class="foot-brand">
      <a class="home-merek" href="index.php">
       <img src="assets/img/logo.svg" alt="Logo Makaronimu" 
     style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
        <?= e(USAHA_NAMA) ?>
      </a>
      <p>Camilan makaroni khas Nusantara dengan aneka rasa yang kaya, berkualitas pilihan, dan hadir untuk menemani setiap momen berharga Anda.</p>
      <div class="sosmed">
        <a href="https://instagram.com/<?= e(KONTAK_IG) ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= ikon('ig') ?></a>
        <a href="https://www.tiktok.com/@<?= e(KONTAK_TIKTOK) ?>" target="_blank" rel="noopener" aria-label="TikTok"><?= ikon('tiktok') ?></a>
      </div>
    </div>
    <div>
      <h4>Program Franchise</h4>
      <ul>
        <li><a href="unit.php?lokasi=outdoor">Kemitraan Outdoor (Kontainer)</a></li>
        <li><a href="unit.php?lokasi=indoor">Kemitraan Indoor (Meja Ruko)</a></li>
        <li><a href="index.php#kemitraan">Alur Kemitraan</a></li>
        <li><a href="pilih-lokasi.php">Pesan Unit Usaha</a></li>
      </ul>
    </div>
    <div>
      <h4>Jelajah Brand</h4>
      <ul>
        <li><a href="index.php#tentang">Tentang <?= e(USAHA_NAMA) ?></a></li>
        <li><a href="index.php#outlet">Lokasi Outlet</a></li>
        <li><a href="antrian.php">Lihat Antrian</a></li>
        <li><a href="kontak.php">Contact</a></li>
      </ul>
    </div>
    <div>
      <h4>Hubungi Kami</h4>
      <ul class="kontak-foot">
        <li><?= ikon('wa') ?> <a href="https://wa.me/<?= e(KONTAK_WA) ?>" target="_blank" rel="noopener"><?= e($wa_tampil) ?></a></li>
        <li><?= ikon('surel') ?> <a href="mailto:<?= e(KONTAK_EMAIL) ?>"><?= e(KONTAK_EMAIL) ?></a></li>
        <li><?= ikon('ig') ?> <a href="https://instagram.com/<?= e(KONTAK_IG) ?>" target="_blank" rel="noopener">@<?= e(KONTAK_IG) ?></a></li>
        <li><?= ikon('tiktok') ?> <a href="https://www.tiktok.com/@<?= e(KONTAK_TIKTOK) ?>" target="_blank" rel="noopener">@<?= e(KONTAK_TIKTOK) ?></a></li>
      </ul>
    </div>
  </div>
  <div class="foot-bawah">
    <span>&copy; <?= date('Y') ?> <?= e(USAHA_NAMA) ?> Indonesia. Hak Cipta Dilindungi Undang-Undang.</span>
    <a href="index.php#kemitraan">Alur &amp; Syarat Kemitraan</a>
  </div>
</footer>
<script>
// Filter kartu outlet per kota
(function () {
  var tombol = document.querySelectorAll('.kota button');
  var kartu = document.querySelectorAll('.kartu-outlet');
  tombol.forEach(function (t) {
    t.addEventListener('click', function () {
      tombol.forEach(function (x) { x.setAttribute('aria-pressed', x === t ? 'true' : 'false'); });
      var kota = t.dataset.kota;
      kartu.forEach(function (k) { k.hidden = kota !== 'semua' && k.dataset.kota !== kota; });
    });
  });
})();
</script>
</body>
</html>
