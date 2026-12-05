<?php
// Menampilkan bukti transfer hanya untuk admin yang sudah login (folder uploads/ ditutup dari akses langsung).
require_once '../includes/functions.php';
butuh_admin();

$f = (string)($_GET['f'] ?? '');
if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|pdf)$/', $f) || !is_file(BUKTI_DIR . $f)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}
$tipe = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'][substr($f, -3)];
header('Content-Type: ' . $tipe);
header('Content-Length: ' . filesize(BUKTI_DIR . $f));
header('Content-Disposition: inline; filename="' . $f . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile(BUKTI_DIR . $f);
