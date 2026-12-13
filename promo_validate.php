<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['valid'=>false,'message'=>'Metode tidak diizinkan.']); exit; }
if (!hash_equals($_SESSION['_csrf'] ?? '', $_POST['_csrf'] ?? '')) { http_response_code(419); echo json_encode(['valid'=>false,'message'=>'Sesi berakhir. Muat ulang halaman.']); exit; }
require_user();
$code = strtoupper(trim($_POST['code'] ?? ''));
$quantity = max(1, min(5, (int)($_POST['quantity'] ?? 1)));
$trainId = (int)($_POST['train_id'] ?? 0);
$q = $db->prepare('SELECT harga FROM train WHERE id=? AND tanggal_berangkat>=CURDATE()');
$q->bind_param('i', $trainId); $q->execute();
$train = $q->get_result()->fetch_assoc();
if (!$train || $code === '') { echo json_encode(['valid'=>false,'message'=>'Kode promo atau jadwal tidak valid.']); exit; }
$subtotal = (float)$train['harga'] * $quantity;
$p = $db->prepare('SELECT * FROM promo_codes WHERE code=? AND is_active=1 AND starts_at<=NOW() AND ends_at>=NOW() AND used_count<quota AND ? >= min_purchase LIMIT 1');
$p->bind_param('sd', $code, $subtotal); $p->execute();
$promo = $p->get_result()->fetch_assoc();
if (!$promo) { echo json_encode(['valid'=>false,'message'=>'Kode promo tidak aktif, kuota habis, atau belum memenuhi minimal pembelian.']); exit; }
$discount = $promo['discount_type']==='PERCENT' ? $subtotal*((float)$promo['discount_value']/100) : (float)$promo['discount_value'];
if ($promo['max_discount'] !== null) $discount = min($discount, (float)$promo['max_discount']);
$discount = min($discount, $subtotal);
echo json_encode(['valid'=>true,'discount'=>$discount,'message'=>'Kode '.$code.' berhasil digunakan. Potongan '.rupiah($discount).'.']);
