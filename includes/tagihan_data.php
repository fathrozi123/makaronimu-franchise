<?php
// Fungsi bersama untuk tagihan (dipakai oleh invoice PDF). Tidak butuh database.

/** Baris kontak usaha untuk kop invoice, diambil dari config.php */
function kontak_usaha(): string {
    $b = [];
    if (defined('KONTAK_WA') && KONTAK_WA) $b[] = 'WhatsApp +' . KONTAK_WA;
    if (defined('KONTAK_EMAIL') && KONTAK_EMAIL) $b[] = KONTAK_EMAIL;
    if (!$b && defined('USAHA_KONTAK')) $b[] = USAHA_KONTAK;
    return implode('   |   ', $b);
}

/**
 * Menyusun baris rincian: tiap elemen [nama, spesifikasi, harga | null (cari sendiri)].
 * Pesanan lama (dibuat sebelum rincian disimpan) hanya menampilkan total, tanpa menebak harga barang.
 */
function baris_tagihan(array $p, array $items): array {
    $ada = $items || (int)$p['unit_harga'] > 0;
    $lokasi = ucfirst($p['lokasi']);
    $kelas  = ucfirst($p['kelas']);
    if (!$ada) {
        return ['baris' => [[$p['unit_nama'], "$lokasi, kelas $kelas (rincian perlengkapan tidak tersimpan)", (int)$p['total']]], 'ada_rincian' => false];
    }
    $baris = [[$p['unit_nama'], "$lokasi, kelas $kelas", (int)$p['unit_harga']]];
    foreach ($items as $it) {
        $baris[] = [$it['nama'], $it['spesifikasi'], $it['cari_sendiri'] ? null : (int)$it['harga']];
    }
    return ['baris' => $baris, 'ada_rincian' => true];
}

/** Total, DP, dan sisa. DP hanya dikurangkan kalau sudah dikonfirmasi admin. */
function ringkas_tagihan(array $p, array $baris): array {
    $jumlah = 0;
    foreach ($baris as $b) if ($b[2] !== null) $jumlah += $b[2];
    $konfirm = $p['status'] === 'dikonfirmasi';
    return ['total' => $jumlah, 'dp' => (int)$p['dp'], 'konfirm' => $konfirm, 'sisa' => $konfirm ? $jumlah - (int)$p['dp'] : $jumlah];
}

/** Angka ke kata bahasa Indonesia: 36000000 -> "tiga puluh enam juta" */
function terbilang(int $n): string {
    $s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    if ($n < 12) return $s[$n];
    if ($n < 20) return terbilang($n - 10) . ' belas';
    if ($n < 100) return terbilang(intdiv($n, 10)) . ' puluh' . ($n % 10 ? ' ' . terbilang($n % 10) : '');
    if ($n < 200) return 'seratus' . ($n > 100 ? ' ' . terbilang($n - 100) : '');
    if ($n < 1000) return terbilang(intdiv($n, 100)) . ' ratus' . ($n % 100 ? ' ' . terbilang($n % 100) : '');
    if ($n < 2000) return 'seribu' . ($n > 1000 ? ' ' . terbilang($n - 1000) : '');
    if ($n < 1000000) return terbilang(intdiv($n, 1000)) . ' ribu' . ($n % 1000 ? ' ' . terbilang($n % 1000) : '');
    if ($n < 1000000000) return terbilang(intdiv($n, 1000000)) . ' juta' . ($n % 1000000 ? ' ' . terbilang($n % 1000000) : '');
    if ($n < 1000000000000) return terbilang(intdiv($n, 1000000000)) . ' miliar' . ($n % 1000000000 ? ' ' . terbilang($n % 1000000000) : '');
    return terbilang(intdiv($n, 1000000000000)) . ' triliun' . ($n % 1000000000000 ? ' ' . terbilang($n % 1000000000000) : '');
}
function terbilang_rupiah(int $n): string {
    return ucfirst($n === 0 ? 'nol' : terbilang($n)) . ' rupiah';
}
