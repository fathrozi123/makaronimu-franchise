// Penampil foto layar penuh untuk galeri (geser kiri/kanan seperti galeri HP).
// Tanpa JavaScript, thumbnail tetap bisa diketuk dan membuka file fotonya.
(function () {
  var thumbs = [].slice.call(document.querySelectorAll('.gal-thumb'));
  if (!thumbs.length) return;

  var gv = document.createElement('div');
  gv.className = 'gv';
  gv.hidden = true;
  gv.setAttribute('role', 'dialog');
  gv.setAttribute('aria-modal', 'true');
  gv.setAttribute('aria-label', 'Penampil foto');
  gv.innerHTML =
    '<div class="gv-bar"><span class="gv-hitung"></span>' +
    '<button type="button" class="gv-tutup">Tutup</button></div>' +
    '<div class="gv-jalur"></div>' +
    '<button type="button" class="gv-nav gv-prev" aria-label="Foto sebelumnya">&lsaquo;</button>' +
    '<button type="button" class="gv-nav gv-next" aria-label="Foto berikutnya">&rsaquo;</button>';
  document.body.appendChild(gv);

  var jalur = gv.querySelector('.gv-jalur');
  var hitung = gv.querySelector('.gv-hitung');
  var tutupBtn = gv.querySelector('.gv-tutup');
  var terakhirFokus = null;

  thumbs.forEach(function (t) {
    var s = document.createElement('div');
    s.className = 'gv-slide';
    var im = document.createElement('img');
    im.src = t.getAttribute('href');
    im.alt = t.querySelector('img').alt;
    im.loading = 'lazy';
    s.appendChild(im);
    jalur.appendChild(s);
  });

  function indeks() {
    return Math.max(0, Math.min(thumbs.length - 1, Math.round(jalur.scrollLeft / (jalur.clientWidth || 1))));
  }
  function tampilHitung() { hitung.textContent = (indeks() + 1) + ' / ' + thumbs.length; }
  function ke(i, halus) {
    i = Math.max(0, Math.min(thumbs.length - 1, i));
    jalur.scrollTo({ left: i * jalur.clientWidth, behavior: halus ? 'smooth' : 'auto' });
  }

  function buka(i) {
    terakhirFokus = document.activeElement;
    gv.hidden = false;
    document.documentElement.classList.add('gv-buka');
    ke(i, false);
    tampilHitung();
    tutupBtn.focus();
    history.pushState({ gv: 1 }, '');   // tombol Back di HP menutup penampil, bukan keluar halaman
  }
  function sembunyi() {
    gv.hidden = true;
    document.documentElement.classList.remove('gv-buka');
    if (terakhirFokus && terakhirFokus.focus) terakhirFokus.focus();
  }
  function tutup() {
    if (history.state && history.state.gv) history.back();   // popstate yang menyembunyikan
    else sembunyi();
  }

  thumbs.forEach(function (t, i) {
    t.addEventListener('click', function (e) { e.preventDefault(); buka(i); });
  });
  tutupBtn.addEventListener('click', tutup);
  gv.querySelector('.gv-prev').addEventListener('click', function () { ke(indeks() - 1, true); });
  gv.querySelector('.gv-next').addEventListener('click', function () { ke(indeks() + 1, true); });
  jalur.addEventListener('scroll', tampilHitung);
  window.addEventListener('popstate', function () { if (!gv.hidden) sembunyi(); });
  window.addEventListener('resize', function () { if (!gv.hidden) ke(indeks(), false); });
  document.addEventListener('keydown', function (e) {
    if (gv.hidden) return;
    if (e.key === 'Escape') tutup();
    else if (e.key === 'ArrowLeft') ke(indeks() - 1, true);
    else if (e.key === 'ArrowRight') ke(indeks() + 1, true);
  });
})();
