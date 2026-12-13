<?php
require 'config.php';
require_admin();

$paymentId = (int)($_GET['id'] ?? 0);
if ($paymentId < 1) {
    http_response_code(404);
    exit('Bukti pembayaran tidak ditemukan.');
}

$query = $db->prepare("SELECT proof_path FROM payments WHERE id=? AND method='TRANSFER_MANUAL' LIMIT 1");
$query->bind_param('i', $paymentId);
$query->execute();
$payment = $query->get_result()->fetch_assoc();
$relative = (string)($payment['proof_path'] ?? '');
$filename = basename($relative);
$expectedPrefix = 'uploads/payment_proofs/';
if (!$payment || !str_starts_with($relative, $expectedPrefix) || $filename === '' || $filename === '.' || $filename === '..') {
    http_response_code(404);
    exit('Bukti pembayaran tidak ditemukan.');
}

$path = __DIR__ . '/uploads/payment_proofs/' . $filename;
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('Berkas bukti pembayaran tidak tersedia.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path);
$allowed = ['image/jpeg', 'image/png', 'application/pdf'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(415);
    exit('Format bukti pembayaran tidak didukung.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . rawurlencode($filename) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header("Content-Security-Policy: default-src 'none'; sandbox");
readfile($path);
exit;
