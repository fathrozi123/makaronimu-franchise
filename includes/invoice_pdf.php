<?php
require_once __DIR__ . '/../lib/fpdf/fpdf.php';
require_once __DIR__ . '/tagihan_data.php';

/** UTF-8 -> Windows-1252 (FPDF memakai font standar PDF) */
function pdf_t($s): string {
    $s = (string)$s;
    if (function_exists('mb_convert_encoding')) return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    if (function_exists('iconv')) return (string)iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
    return preg_replace('/[^\x20-\x7E]/', '?', $s);
}
function pdf_rp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

class InvoicePdf extends FPDF
{
    public string $kodeInv = '';
    public string $usaha = '';

    function Header(): void
    {
        if ($this->PageNo() === 1) return;   // halaman 1 memakai kop besar yang digambar manual
        $this->SetFillColor(142, 21, 17);
        $this->Rect(0, 0, 210, 14, 'F');
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetXY(15, 4);
        $this->Cell(90, 6, pdf_t($this->usaha));
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(90, 6, pdf_t('Invoice ' . $this->kodeInv . ' (lanjutan)'), 0, 0, 'R');
        $this->SetY(22);
    }

    function Footer(): void
    {
        $this->SetY(-13);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(130, 130, 130);
        $this->Cell(0, 5, pdf_t('Halaman ' . $this->PageNo() . ' dari {nb}'), 0, 0, 'C');
    }

    /** Pecah teks per kata sesuai lebar kolom (mm), memakai font yang sedang aktif */
    function bungkus(string $teks, float $lebar): array
    {
        $kata = preg_split('/\s+/', trim($teks)) ?: [];
        $baris = []; $cur = '';
        foreach ($kata as $k) {
            $coba = $cur === '' ? $k : $cur . ' ' . $k;
            if ($cur === '' || $this->GetStringWidth(pdf_t($coba)) <= $lebar) $cur = $coba;
            else { $baris[] = $cur; $cur = $k; }
        }
        if ($cur !== '') $baris[] = $cur;
        return $baris ?: [''];
    }
}

function buat_invoice_pdf(array $p, array $items, ?int $noAntrian = null): InvoicePdf
{
    $usaha  = defined('USAHA_NAMA') ? USAHA_NAMA : 'Kontainer Usaha';
    $bank   = defined('BANK_NAMA') ? BANK_NAMA : '';
    $norek  = defined('BANK_NOREK') ? BANK_NOREK : '';
    $atas   = defined('BANK_ATAS') ? BANK_ATAS : '';

    ['baris' => $baris, 'ada_rincian' => $ada] = baris_tagihan($p, $items);
    $r = ringkas_tagihan($p, $baris);

    $pdf = new InvoicePdf('P', 'mm', 'A4');
    $pdf->kodeInv = $p['kode'];
    $pdf->usaha = $usaha;
    $pdf->SetTitle(pdf_t('Invoice ' . $p['kode']));
    $pdf->SetAuthor(pdf_t($usaha));
    $pdf->AliasNbPages();
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    $merahTua = [142, 21, 17]; $kuning = [240, 185, 11]; $krem = [255, 244, 224]; $garis = [226, 208, 190];
    $teks = [30, 30, 30]; $abu = [110, 110, 110];
    $fill = fn(array $c) => $pdf->SetFillColor($c[0], $c[1], $c[2]);
    $warna = fn(array $c) => $pdf->SetTextColor($c[0], $c[1], $c[2]);

    // ---------- kop ----------
    $fill($merahTua); $pdf->Rect(0, 0, 210, 38, 'F');
    $fill($kuning);   $pdf->Rect(0, 38, 210, 2.5, 'F');
    $warna([255, 255, 255]);
    $pdf->SetFont('Helvetica', 'B', 22);
    $pdf->SetXY(15, 10);
    $pdf->Cell(105, 10, pdf_t($usaha));
    $pdf->SetFont('Helvetica', '', 9);
    $warna([255, 232, 205]);
    $pdf->SetXY(15, 22);
    $pdf->Cell(105, 5, pdf_t(kontak_usaha()));
    $warna([255, 255, 255]);
    $pdf->SetFont('Helvetica', 'B', 28);
    $pdf->SetXY(120, 9);
    $pdf->Cell(75, 12, 'INVOICE', 0, 0, 'R');
    $pdf->SetFont('Helvetica', '', 10);
    $warna([255, 232, 205]);
    $pdf->SetXY(120, 22);
    $pdf->Cell(75, 6, pdf_t('No. ' . $p['kode']), 0, 0, 'R');

    // ---------- ditagihkan kepada & info ----------
    $y0 = 49;
    $warna($abu);
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetXY(15, $y0);
    $pdf->Cell(95, 5, 'DITAGIHKAN KEPADA');
    $warna($teks);
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->SetXY(15, $y0 + 6);
    $pdf->Cell(95, 7, pdf_t($p['nama']));
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetXY(15, $y0 + 14);
    $pdf->Cell(95, 5, pdf_t('WhatsApp: ' . $p['whatsapp']));
    if (!empty($p['email'])) {
        $pdf->SetXY(15, $y0 + 20);
        $pdf->Cell(95, 5, pdf_t('Email: ' . $p['email']));
    }

    $info = [
        'Tanggal'      => date('d/m/Y', strtotime($p['created_at'])),
        'Jenis usaha'  => ucfirst($p['lokasi']),
        'Kelas'        => ucfirst($p['kelas']),
        'No. antrian'  => $noAntrian ? '#' . $noAntrian : 'Belum masuk antrian',
    ];
    $yy = $y0;
    foreach ($info as $label => $nilai) {
        $pdf->SetFont('Helvetica', '', 9);
        $warna($abu);
        $pdf->SetXY(120, $yy);
        $pdf->Cell(28, 6, pdf_t($label));
        $pdf->SetFont('Helvetica', 'B', 9);
        $warna($teks);
        $pdf->Cell(47, 6, pdf_t($nilai), 0, 0, 'R');
        $yy += 6;
    }
    // lencana status
    $stat = ['menunggu' => ['MENUNGGU KONFIRMASI DP', [196, 125, 0]], 'dikonfirmasi' => ['DP DIKONFIRMASI', [27, 122, 67]], 'ditolak' => ['DP DITOLAK', [179, 38, 30]]];
    [$statTeks, $statWarna] = $stat[$p['status']] ?? [strtoupper($p['status']), $abu];
    $fill($statWarna);
    $pdf->Rect(135, $yy + 1, 60, 7, 'F');
    $warna([255, 255, 255]);
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->SetXY(135, $yy + 1);
    $pdf->Cell(60, 7, pdf_t($statTeks), 0, 0, 'C');
    $yTabel = max($y0 + 28, $yy + 14);

    // ---------- tabel rincian ----------
    $kolNo = 12; $kolDesk = 113; $kolHarga = 55;
    $gambarHeader = function (float $y) use ($pdf, $fill, $warna, $merahTua, $kolNo, $kolDesk, $kolHarga) {
        $fill($merahTua);
        $pdf->Rect(15, $y, $kolNo + $kolDesk + $kolHarga, 9, 'F');
        $warna([255, 255, 255]);
        $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->SetXY(15, $y);
        $pdf->Cell($kolNo, 9, 'No', 0, 0, 'C');
        $pdf->Cell($kolDesk, 9, 'Deskripsi', 0, 0, 'L');
        $pdf->Cell($kolHarga, 9, 'Harga', 0, 0, 'R');
        return $y + 9;
    };
    $y = $gambarHeader($yTabel);

    foreach ($baris as $i => [$nama, $spek, $harga]) {
        $pdf->SetFont('Helvetica', '', 8.5);
        $barisSpek = $pdf->bungkus((string)$spek, $kolDesk - 6);
        $h = 8 + count($barisSpek) * 4.3 + 2;
        if ($y + $h > 262) {
            $pdf->AddPage();
            $y = $gambarHeader(22);
        }
        if ($i % 2 === 1) { $fill($krem); $pdf->Rect(15, $y, $kolNo + $kolDesk + $kolHarga, $h, 'F'); }
        $pdf->SetDrawColor($garis[0], $garis[1], $garis[2]);
        $pdf->SetLineWidth(0.2);
        $pdf->Line(15, $y + $h, 195, $y + $h);

        $warna($teks);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetXY(15, $y + 1.5);
        $pdf->Cell($kolNo, 6, (string)($i + 1), 0, 0, 'C');
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->SetXY(15 + $kolNo + 3, $y + 1.5);
        $pdf->Cell($kolDesk - 6, 6, pdf_t($nama));
        $warna($abu);
        $pdf->SetFont('Helvetica', '', 8.5);
        foreach ($barisSpek as $k => $ln) {
            $pdf->SetXY(15 + $kolNo + 3, $y + 7.5 + $k * 4.3);
            $pdf->Cell($kolDesk - 6, 4.3, pdf_t($ln));
        }
        $pdf->SetXY(15 + $kolNo + $kolDesk, $y + 1.5);
        if ($harga === null) {
            $pdf->SetFont('Helvetica', 'I', 9.5);
            $warna($abu);
            $pdf->Cell($kolHarga - 3, 6, 'Cari sendiri', 0, 0, 'R');
        } else {
            $pdf->SetFont('Helvetica', 'B', 10.5);
            $warna($teks);
            $pdf->Cell($kolHarga - 3, 6, pdf_rp($harga), 0, 0, 'R');
        }
        $y += $h;
    }

    // ---------- ringkasan ----------
    if ($y > 205) { $pdf->AddPage(); $y = 22; }
    $y += 6;

    // kiri: terbilang
    $fill($krem);
    $pdf->SetDrawColor($garis[0], $garis[1], $garis[2]);
    $pdf->Rect(15, $y, 88, 26, 'DF');
    $warna($abu);
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetXY(19, $y + 3);
    $pdf->Cell(80, 4, 'TERBILANG (TOTAL)');
    $warna($teks);
    $pdf->SetFont('Helvetica', 'I', 10);
    $pdf->SetXY(19, $y + 8.5);
    $pdf->MultiCell(80, 4.8, pdf_t(terbilang_rupiah($r['total'])));

    // kanan: total, DP, sisa
    $xk = 110; $wk = 85;
    $pdf->SetFont('Helvetica', '', 10);
    $warna($teks);
    $pdf->SetXY($xk, $y);
    $pdf->Cell($wk * 0.5, 8, 'Total');
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->Cell($wk * 0.5 - 3, 8, pdf_rp($r['total']), 0, 0, 'R');
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetXY($xk, $y + 8);
    $pdf->Cell($wk * 0.5, 8, pdf_t($r['konfirm'] ? 'DP dibayar' : 'DP diajukan *'));
    $pdf->Cell($wk * 0.5 - 3, 8, ($r['konfirm'] ? '- ' : '') . pdf_rp($r['dp']), 0, 0, 'R');
    $pdf->Line($xk, $y + 16.5, 195, $y + 16.5);
    $fill($merahTua);
    $pdf->Rect($xk, $y + 18, $wk, 12, 'F');
    $warna([255, 255, 255]);
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetXY($xk + 3, $y + 18);
    $pdf->Cell(36, 12, 'SISA TAGIHAN');
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->Cell($wk - 39 - 3, 12, pdf_rp($r['sisa']), 0, 0, 'R');
    $y += 34;

    // ---------- informasi pembayaran & catatan ----------
    if ($y > 238) { $pdf->AddPage(); $y = 22; }
    $warna($merahTua);
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetXY(15, $y);
    $pdf->Cell(88, 6, 'INFORMASI PEMBAYARAN');
    $pdf->SetDrawColor($merahTua[0], $merahTua[1], $merahTua[2]);
    $pdf->SetLineWidth(0.5);
    $pdf->Line(15, $y + 6.5, 103, $y + 6.5);
    $warna($teks);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetXY(15, $y + 9);
    $pdf->Cell(88, 5, pdf_t('Transfer ke ' . $bank));
    $pdf->SetFont('Helvetica', 'B', 15);
    $pdf->SetXY(15, $y + 15);
    $pdf->Cell(88, 8, pdf_t($norek));
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetXY(15, $y + 24);
    $pdf->Cell(88, 5, pdf_t('a.n. ' . $atas));

    $catat = ['Sisa tagihan dilunasi setelah antrian Anda dipanggil.',
              'Harga pada invoice ini adalah harga saat pemesanan dibuat dan tidak berubah walau daftar harga diperbarui.'];
    if (!$r['konfirm']) $catat[] = '* DP belum dikonfirmasi admin sehingga belum dikurangkan dari tagihan.';
    if (!$ada) $catat[] = 'Pesanan ini dibuat sebelum rincian perlengkapan disimpan, sehingga hanya total yang ditampilkan.';
    $warna($abu);
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetXY(110, $y);
    $pdf->Cell(85, 5, 'CATATAN');
    $pdf->SetFont('Helvetica', '', 8.5);
    $yc = $y + 6;
    foreach ($catat as $c) {
        $pdf->SetXY(110, $yc);
        $pdf->MultiCell(85, 4.3, pdf_t('- ' . $c));
        $yc = $pdf->GetY() + 1;
    }

    $y = max($y + 34, $yc + 4);
    $warna($teks);
    $pdf->SetFont('Helvetica', 'I', 9.5);
    $pdf->SetXY(15, $y);
    $pdf->Cell(180, 6, pdf_t('Terima kasih telah mempercayai ' . $usaha . '.'), 0, 0, 'C');
    return $pdf;
}
