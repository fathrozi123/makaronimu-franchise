<?php
// Proposal kemitraan (PDF) dibuat otomatis dari harga terbaru di database.
require_once 'includes/functions.php';
require_once 'includes/invoice_pdf.php';   // memuat FPDF + pdf_t()

$pdo = db();
$units = $pdo->query("SELECT * FROM unit WHERE aktif = 1 ORDER BY lokasi, harga")->fetchAll();
$items = $pdo->query("SELECT * FROM item WHERE aktif = 1 ORDER BY lokasi, FIELD(kelas,'biasa','sedang','tinggi'), id")->fetchAll();

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(true, 18);
$pdf->SetTitle(pdf_t('Proposal Kemitraan ' . USAHA_NAMA));
$pdf->AddPage();

function judul_bagian(FPDF $p, string $t): void {
    $p->Ln(3); $p->SetFont('Helvetica', 'B', 13); $p->SetTextColor(185, 20, 35);
    $p->Cell(0, 8, pdf_t($t), 0, 1); $p->SetTextColor(40, 44, 52);
}
function baris_harga(FPDF $p, string $kiri, string $kanan, bool $tebal = false): void {
    $p->SetFont('Helvetica', $tebal ? 'B' : '', 10);
    $p->Cell(125, 6.5, pdf_t($kiri)); $p->Cell(0, 6.5, pdf_t($kanan), 0, 1, 'R');
}

$pdf->SetFillColor(225, 29, 46); $pdf->Rect(0, 0, 210, 38, 'F');
$pdf->SetTextColor(255, 255, 255); $pdf->SetFont('Helvetica', 'B', 22); $pdf->SetXY(15, 10);
$pdf->Cell(0, 10, pdf_t('Proposal Kemitraan ' . USAHA_NAMA), 0, 1);
$pdf->SetFont('Helvetica', '', 10); $pdf->SetX(15);
$pdf->Cell(0, 6, pdf_t('Dicetak ' . date('d-m-Y') . '. Harga dapat berubah; pesanan memakai harga saat dikirim.'));
$pdf->SetY(46); $pdf->SetTextColor(40, 44, 52);

judul_bagian($pdf, 'Cara bergabung');
$pdf->SetFont('Helvetica', '', 10);
foreach (['Pilih jenis kemitraan: outdoor (kontainer) atau indoor (meja ruko).', 'Pilih unit dan kelas perlengkapan (Biasa, Sedang, Tinggi).',
          'Centang perlengkapan yang dibutuhkan lalu baca Syarat & Ketentuan.', 'Bayar DP minimal ' . rp(DP_MINIMAL) . ' dan unggah bukti transfer.',
          'Admin mengonfirmasi pembayaran, lalu Anda masuk daftar antrian. Sisa pembayaran dilunasi saat antrian dipanggil.'] as $i => $t) {
    $pdf->SetX(15); $pdf->MultiCell(180, 5.5, pdf_t(($i + 1) . '. ' . $t));
}

foreach (['outdoor' => 'Outdoor: kontainer usaha', 'indoor' => 'Indoor: meja ruko'] as $lok => $nama) {
    judul_bagian($pdf, $nama);
    foreach ($units as $u) if ($u['lokasi'] === $lok) {
        baris_harga($pdf, $u['nama'] . ($u['deskripsi'] ? ' - ' . $u['deskripsi'] : ''), rp($u['harga']), true);
    }
    foreach (KELAS as $kk => $kd) {
        $sub = 0; $baris = [];
        foreach ($items as $it) if ($it['lokasi'] === $lok && $it['kelas'] === $kk) { $baris[] = $it; if (!$it['cari_sendiri']) $sub += (int)$it['harga']; }
        if (!$baris) continue;
        $pdf->Ln(1.5); $pdf->SetFont('Helvetica', 'B', 10); $pdf->Cell(0, 6, pdf_t('Perlengkapan kelas ' . $kd['nama']), 0, 1);
        foreach ($baris as $it) baris_harga($pdf, '   ' . $it['nama'] . ': ' . $it['spesifikasi'], $it['cari_sendiri'] ? 'cari sendiri' : rp($it['harga']));
        baris_harga($pdf, '   Subtotal perlengkapan', rp($sub), true);
    }
}

judul_bagian($pdf, 'Hubungi kami');
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 6, pdf_t('WhatsApp +' . KONTAK_WA . '   |   ' . KONTAK_EMAIL), 0, 1);

$pdf->Output('D', 'Proposal-Kemitraan-' . preg_replace('/[^A-Za-z0-9]/', '', USAHA_NAMA) . '.pdf');
