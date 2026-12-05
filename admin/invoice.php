<?php
require_once '../includes/functions.php';
require_once '../includes/invoice_pdf.php';
butuh_admin();

$d = ambil_pesanan_lengkap((int)($_GET['id'] ?? 0));
if (!$d) { http_response_code(404); exit('Pesanan tidak ditemukan.'); }

$pdf = buat_invoice_pdf($d['p'], $d['items'], $d['no_antrian']);
$nama = 'Invoice-' . preg_replace('/[^A-Za-z0-9._-]/', '', $d['p']['kode']) . '.pdf';
$pdf->Output('D', $nama);   // D = langsung diunduh
exit;
