<?php
// Data dan helper untuk halaman Home, Kontak, Outlet, dan Legal.

/** Ikon garis (24x24, mengikuti warna teks). */
function ikon(string $nama, int $ukuran = 20): string {
    static $p = [
        'pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'kalender' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'putar'    => '<polygon points="6 3 20 12 6 21 6 3"/>',
        'daun'     => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        'api'      => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5Z"/>',
        'truk'     => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
        'mahkota'  => '<path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/>',
        'bintang'  => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'hati'     => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'keranjang'=> '<path d="m15 11-1 9"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.7-7.4"/><path d="M4.5 15.5h15"/><path d="m5 11 4-7"/><path d="m9 11 1 9"/>',
        'toko'     => '<path d="M3 9 4.5 4h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>',
        'peta'     => '<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" x2="9" y1="3" y2="18"/><line x1="15" x2="15" y1="6" y2="21"/>',
        'grafik'   => '<path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/>',
        'persen'   => '<line x1="19" x2="5" y1="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
        'unduh'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'user'     => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'wa'       => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="M9 10c0 3 2 5 5 5l1.2-1.4-2-1-.8.7c-.9-.4-1.6-1.1-2-2l.7-.8-1-2Z"/>',
        'lencana'  => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'jam'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
    return '<svg class="ik" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($p[$nama] ?? '') . '</svg>';
}

/**
 * Daftar outlet yang tampil di Home. CONTOH dari desain: ganti dengan outlet sungguhan.
 * Kolom 'rating' dan 'ulasan' boleh dihapus; kalau tidak ada, bintang tidak ditampilkan.
 */
function daftar_outlet(): array {
    return [
        ['slug' => 'tebet-raya',     'nama' => 'Outlet Tebet Raya',     'kota' => 'Jakarta',   'wilayah' => 'Jakarta Selatan', 'alamat' => 'Jl. Tebet Raya No. 42B, Tebet, Jakarta Selatan',      'jam' => ['10:00', '22:00'], 'rating' => 4.9, 'ulasan' => 820],
        ['slug' => 'dago-plaza',     'nama' => 'Outlet Dago Plaza',     'kota' => 'Bandung',   'wilayah' => 'Bandung',         'alamat' => 'Jl. H. Juanda No. 112, Dago, Bandung',                 'jam' => ['10:00', '22:00'], 'rating' => 4.8, 'ulasan' => 620],
        ['slug' => 'gubeng-station', 'nama' => 'Outlet Gubeng Station', 'kota' => 'Surabaya',  'wilayah' => 'Surabaya',        'alamat' => 'Jl. Gubeng Pojok No. 17, Gubeng, Surabaya',            'jam' => ['10:00', '22:00'], 'rating' => 4.8, 'ulasan' => 640],
        ['slug' => 'malioboro-hub',  'nama' => 'Outlet Malioboro Hub',  'kota' => 'Yogyakarta','wilayah' => 'Yogyakarta',      'alamat' => 'Jl. Malioboro No. 86, D.I. Yogyakarta',                'jam' => ['10:00', '22:00'], 'rating' => 5.0, 'ulasan' => 516],
        ['slug' => 'simpang-lima',   'nama' => 'Outlet Simpang Lima',   'kota' => 'Semarang',  'wilayah' => 'Semarang',        'alamat' => 'Jl. Pahlawan No. 12, Simpang Lima, Semarang',          'jam' => ['10:00', '22:00'], 'rating' => 4.8, 'ulasan' => 620],
        ['slug' => 'suhaa-kampus',   'nama' => "Outlet Suha'a Kampus",  'kota' => 'Malang',    'wilayah' => 'Malang',          'alamat' => 'Jl. Soekarno Hatta No. 45, Malang',                    'jam' => ['10:00', '22:00'], 'rating' => 4.9, 'ulasan' => 782],
    ];
}
function cari_outlet(string $slug): ?array {
    foreach (daftar_outlet() as $o) if ($o['slug'] === $slug) return $o;
    return null;
}
/** true bila sekarang (WIB) berada dalam jam buka outlet. */
function outlet_buka(array $o): bool {
    $now = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('H:i');
    return $now >= $o['jam'][0] && $now < $o['jam'][1];
}
function url_maps(array $o): string {
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($o['nama'] . ' ' . $o['alamat']);
}
function url_wa(string $pesan = ''): string {
    return 'https://wa.me/' . KONTAK_WA . ($pesan !== '' ? '?text=' . rawurlencode($pesan) : '');
}

/** Harga unit termurah yang aktif, ditulis ringkas ("Mulai Rp 8 Jutaan"). Bila database tidak terjangkau: teks cadangan. */
function investasi_mulai(): string {
    try {
        $h = (int)db()->query('SELECT MIN(harga) FROM unit WHERE aktif = 1')->fetchColumn();
    } catch (Throwable $e) { $h = 0; }
    if ($h <= 0) return 'Hubungi kami';
    if ($h < 1000000) return 'Mulai ' . rp($h);
    $juta = round($h / 1000000, 1);
    return 'Mulai Rp ' . str_replace('.', ',', rtrim(rtrim(number_format($juta, 1, '.', ''), '0'), '.')) . ' Jutaan';
}

/** Foto hero: pakai assets/img/hero.(jpg|png|webp) kalau Anda unggah foto asli; kalau tidak, ilustrasi bawaan. */
function gambar_hero(): string {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) if (is_file(__DIR__ . '/../assets/img/hero.' . $x)) return 'assets/img/hero.' . $x;
    return 'assets/img/hero-makaroni.svg';
}
function gambar_tentang(): string {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) if (is_file(__DIR__ . '/../assets/img/tentang.' . $x)) return 'assets/img/tentang.' . $x;
    return gambar_hero();
}
