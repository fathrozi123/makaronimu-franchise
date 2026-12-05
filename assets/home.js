// Menu mobile + filter kota di daftar outlet. Tanpa JavaScript, semua outlet tetap tampil.
(function () {
  var tombol = document.querySelector('.nav-tombol'), menu = document.getElementById('menu-utama');
  if (tombol && menu) {
    tombol.addEventListener('click', function () {
      var buka = menu.classList.toggle('terbuka');
      tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
      tombol.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
    });
    menu.addEventListener('click', function (e) { if (e.target.tagName === 'A') menu.classList.remove('terbuka'); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { menu.classList.remove('terbuka'); tombol.setAttribute('aria-expanded', 'false'); } });
  }

  var filter = document.querySelector('[data-filter-kota]');
  if (!filter) return;
  var kartu = document.querySelectorAll('.kartu-outlet');
  filter.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-kota]');
    if (!b) return;
    filter.querySelectorAll('button').forEach(function (x) {
      var aktif = x === b;
      x.classList.toggle('aktif', aktif);
      x.setAttribute('aria-pressed', aktif ? 'true' : 'false');
    });
    kartu.forEach(function (k) { k.hidden = b.dataset.kota !== '' && k.dataset.kota !== b.dataset.kota; });
  });
})();
