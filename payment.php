<?php
require 'config.php';
$me = require_user();
$code = trim($_GET['code'] ?? $_POST['code'] ?? '');
$q = $db->prepare('SELECT b.*,t.namaKai,t.kodeKai,t.asal,t.tujuan,t.tanggal_berangkat,t.jam_berangkat,t.jam_tiba,u.deposit FROM bookings b JOIN train t ON t.id=b.train_id JOIN customer_users u ON u.id=b.customer_id WHERE b.booking_code=? AND b.customer_id=?');
$q->bind_param('si', $code, $me['id']); $q->execute();
$booking = $q->get_result()->fetch_assoc();
if (!$booking) { flash('error', 'Pemesanan tidak ditemukan.'); go('my_tickets.php'); }

if ($booking['status'] === 'PENDING' && strtotime($booking['expires_at']) <= time()) {
    $expire = $db->prepare("UPDATE bookings SET status='EXPIRED' WHERE id=? AND status='PENDING' AND expires_at<=NOW()");
    $expire->bind_param('i', $booking['id']); $expire->execute();
    $booking['status'] = 'EXPIRED';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $method = ($_POST['method'] ?? 'WALLET') === 'TRANSFER_MANUAL' ? 'TRANSFER_MANUAL' : 'WALLET';
    $db->begin_transaction();
    $uploadedPath = null;
    try {
        $lock = $db->prepare('SELECT status,expires_at,total FROM bookings WHERE id=? AND customer_id=? FOR UPDATE');
        $lock->bind_param('ii', $booking['id'], $me['id']); $lock->execute();
        $fresh = $lock->get_result()->fetch_assoc();
        if (!$fresh || $fresh['status'] !== 'PENDING' || strtotime($fresh['expires_at']) <= time()) {
            throw new Exception('Pemesanan sudah kedaluwarsa atau tidak dapat dibayar.');
        }
        $manualCheck = $db->prepare("SELECT id FROM payments WHERE booking_id=? AND method='TRANSFER_MANUAL' AND status='PENDING' LIMIT 1 FOR UPDATE");
        $manualCheck->bind_param('i', $booking['id']); $manualCheck->execute();
        if ($manualCheck->get_result()->num_rows > 0) {
            throw new Exception('Bukti transfer untuk pesanan ini sudah menunggu verifikasi admin.');
        }

        $paymentReference = 'PAY'.strtoupper(bin2hex(random_bytes(5)));
        if ($method === 'WALLET') {
            $balanceQuery = $db->prepare('SELECT deposit FROM customer_users WHERE id=? FOR UPDATE');
            $balanceQuery->bind_param('i', $me['id']); $balanceQuery->execute();
            $balance = (float)$balanceQuery->get_result()->fetch_assoc()['deposit'];
            if ($balance < (float)$fresh['total']) throw new Exception('Saldo tidak mencukupi. Silakan top up atau pilih transfer manual.');
            $deduct = $db->prepare('UPDATE customer_users SET deposit=deposit-? WHERE id=?');
            $deduct->bind_param('di', $fresh['total'], $me['id']); $deduct->execute();
            $payment = $db->prepare("INSERT INTO payments(booking_id,customer_id,amount,method,status,reference_code) VALUES(?,?,?,'WALLET','SUCCESS',?)");
            $payment->bind_param('iids', $booking['id'], $me['id'], $fresh['total'], $paymentReference); $payment->execute();
            $paid = $db->prepare("UPDATE bookings SET status='PAID' WHERE id=? AND status='PENDING'");
            $paid->bind_param('i', $booking['id']); $paid->execute();
            if ($paid->affected_rows !== 1) throw new Exception('Status pemesanan berubah. Silakan periksa tiket saya.');
            $wallet = $db->prepare("INSERT INTO wallet_transactions(customer_id,type,amount,status,reference_code,note) VALUES(?,'PAYMENT',?,'SUCCESS',?,'Pembayaran tiket kereta')");
            $wallet->bind_param('ids', $me['id'], $fresh['total'], $paymentReference); $wallet->execute();
            $db->commit();
            go('payment.php?code='.urlencode($code).'&success=1');
        }

        if (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Unggah bukti transfer terlebih dahulu. Format yang diterima: JPG, PNG, atau PDF (maksimal 5 MB).');
        }
        $file = $_FILES['proof'];
        if ((int)$file['size'] > 5 * 1024 * 1024) throw new Exception('Ukuran bukti transfer melebihi 5 MB.');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'];
        if (!isset($allowed[$mime])) throw new Exception('Format bukti tidak didukung. Gunakan file JPG, PNG, atau PDF.');
        $uploadDir = __DIR__.'/uploads/payment_proofs';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) throw new Exception('Folder penyimpanan bukti pembayaran tidak dapat dibuat.');
        $fileName = $paymentReference.'.'.$allowed[$mime];
        $absolutePath = $uploadDir.'/'.$fileName;
        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) throw new Exception('Bukti transfer gagal disimpan. Coba unggah ulang.');
        $uploadedPath = 'uploads/payment_proofs/'.$fileName;
        $payment = $db->prepare("INSERT INTO payments(booking_id,customer_id,amount,method,status,reference_code,proof_path) VALUES(?,?,?,'TRANSFER_MANUAL','PENDING',?,?)");
        $payment->bind_param('iidss', $booking['id'], $me['id'], $fresh['total'], $paymentReference, $uploadedPath); $payment->execute();
        $extend = $db->prepare('UPDATE bookings SET expires_at=DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id=? AND status=\'PENDING\'');
        $extend->bind_param('i', $booking['id']); $extend->execute();
        $db->commit();
        flash('success', 'Bukti transfer berhasil dikirim dan sedang menunggu verifikasi admin.');
        go('payment.php?code='.urlencode($code).'&submitted=1');
    } catch (Throwable $error) {
        $db->rollback();
        if ($uploadedPath && is_file(__DIR__.'/'.$uploadedPath)) @unlink(__DIR__.'/'.$uploadedPath);
        flash('error', $error->getMessage());
        go('payment.php?code='.urlencode($code));
    }
}

$passengerQuery = $db->prepare('SELECT * FROM booking_passengers WHERE booking_id=? ORDER BY seat_code');
$passengerQuery->bind_param('i', $booking['id']); $passengerQuery->execute();
$passengers = $passengerQuery->get_result()->fetch_all(MYSQLI_ASSOC);
$paymentQuery = $db->prepare('SELECT * FROM payments WHERE booking_id=? ORDER BY id DESC LIMIT 1');
$paymentQuery->bind_param('i', $booking['id']); $paymentQuery->execute();
$lastPayment = $paymentQuery->get_result()->fetch_assoc();
$successView = $booking['status'] === 'PAID';
$submittedView = $booking['status'] === 'PENDING' && $lastPayment && $lastPayment['method']==='TRANSFER_MANUAL' && $lastPayment['status']==='PENDING';
$secondsLeft = max(0, strtotime($booking['expires_at']) - time());
layout_start('Pembayaran');
?>
<?php if($successView): ?>
  <section class="card success-card">
    <div class="success-icon"><?=icon_svg('check','l')?></div>
    <span class="badge b-ok">Pembayaran berhasil</span>
    <h1 style="font-size:28px;margin:12px 0 8px">Tiket kamu sudah aktif</h1>
    <p class="muted">Pembayaran untuk pesanan <strong><?=e($code)?></strong> telah berhasil diproses. Boarding pass siap dibuka.</p>
    <div class="ticket-actions" style="justify-content:center"><a class="btn btn-gold lg" href="ticket.php?code=<?=urlencode($code)?>">Lihat e-tiket <?=icon_svg('arrow','s')?></a><a class="btn btn-ghost" href="index.php">Ke beranda</a></div>
  </section>
<?php elseif($submittedView): ?>
  <section class="card success-card">
    <div class="success-icon" style="background:#fff1cc;color:#8a5a00"><?=icon_svg('clock','l')?></div>
    <span class="badge b-wait">Menunggu verifikasi</span>
    <h1 style="font-size:28px;margin:12px 0 8px">Bukti transfer sudah dikirim</h1>
    <p class="muted">Admin perlu memeriksa bukti pembayaran sebelum tiket diaktifkan. Kode pesanan kamu: <strong><?=e($code)?></strong>.</p>
    <div class="ticket-actions" style="justify-content:center"><a class="btn btn-primary" href="my_tickets.php">Lihat status pesanan</a><a class="btn btn-ghost" href="index.php">Ke beranda</a></div>
  </section>
<?php elseif($booking['status'] === 'EXPIRED' || $booking['status'] === 'CANCELLED'): ?>
  <section class="card success-card"><div class="success-icon" style="background:var(--bad-soft);color:var(--bad)"><?=icon_svg('x','l')?></div><h1 style="font-size:28px">Pesanan tidak dapat dibayar</h1><p class="muted">Status pesanan: <?=e($booking['status'])?>. Silakan cari jadwal dan buat pesanan baru.</p><a class="btn btn-primary" href="index.php">Cari kereta</a></section>
<?php else: ?>
<div class="page-head"><div><div class="page-kicker">Langkah 2 dari 3 · Pembayaran</div><h1>Selesaikan pembayaran</h1><p>Periksa ringkasan perjalanan sebelum melanjutkan.</p></div><span class="badge b-wait">Menunggu pembayaran</span></div>
<div class="steps"><span class="s done"><i><?=icon_svg('check','s')?></i>Pilih kursi</span><span class="line"></span><span class="s on"><i>2</i>Pembayaran</span><span class="line"></span><span class="s"><i>3</i>E-tiket</span></div>
<div class="timer" data-countdown="<?=strtotime($booking['expires_at'])?>"><span data-countdown-label><?=icon_svg('clock','s')?>Selesaikan pembayaran sebelum waktu habis</span><b data-countdown-value>--:--</b></div>
<div class="payment-layout">
  <section class="card">
    <div class="booking-section-title"><h2>Ringkasan perjalanan</h2><?=icon_svg('ticket','l')?></div>
    <div class="bp-route"><div><div class="c" style="font-size:32px"><?=e(strtoupper(mb_substr($booking['asal'],0,3)))?></div><small><?=e($booking['asal'])?></small></div><div><?=icon_svg('train','l')?></div><div class="r"><div class="c" style="font-size:32px"><?=e(strtoupper(mb_substr($booking['tujuan'],0,3)))?></div><small><?=e($booking['tujuan'])?></small></div></div>
    <div class="bp-grid">
      <div><small>Kereta</small><b><?=e($booking['namaKai'])?></b></div>
      <div><small>Tanggal</small><b><?=e(date('d M Y',strtotime($booking['tanggal_berangkat'])))?></b></div>
      <div><small>Berangkat</small><b><?=e(substr($booking['jam_berangkat'],0,5))?></b></div>
      <div><small>Kode booking</small><b><?=e($code)?></b></div>
    </div>
    <div class="divider" style="border-top:1px dashed var(--line);margin:20px 0"></div>
    <h3 style="font-size:15px;margin-bottom:10px">Penumpang dan kursi</h3>
    <?php foreach($passengers as $passenger): ?><div class="row between" style="padding:8px 0;border-top:1px solid var(--line)"><span><?=e($passenger['passenger_name'])?></span><span class="seatchip"><?=e($passenger['seat_code'])?></span></div><?php endforeach; ?>
    <div class="sum-line" style="margin-top:12px"><span class="muted">Subtotal</span><strong><?=rupiah($booking['subtotal'])?></strong></div>
    <div class="sum-line"><span class="muted">Diskon<?= $booking['promo_code'] ? ' · '.e($booking['promo_code']) : '' ?></span><strong class="plus">− <?=rupiah($booking['discount'])?></strong></div>
    <div class="payment-total"><span>Total pembayaran</span><span><?=rupiah($booking['total'])?></span></div>
  </section>
  <aside class="card">
    <div class="booking-section-title"><h2>Metode pembayaran</h2><?=icon_svg('wallet','l')?></div>
    <?php if($lastPayment && $lastPayment['status']==='REJECTED'): ?><div class="flash flash-error">Pembayaran sebelumnya ditolak. Periksa kembali bukti atau gunakan metode lain.</div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" data-loading-form>
      <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="code" value="<?=e($code)?>"><input type="hidden" name="method" value="WALLET">
      <div data-payment-group>
        <button type="button" class="payment-option on" data-payment-method="WALLET" aria-pressed="true"><span class="ic"><?=icon_svg('wallet')?></span><span><strong>Dompet TiketKereta</strong><small class="muted" style="display:block;font-size:12px">Saldo tersedia: <?=rupiah($booking['deposit'])?></small></span><span class="rd"><?=icon_svg('check')?></span></button>
        <button type="button" class="payment-option" data-payment-method="TRANSFER_MANUAL" aria-pressed="false"><span class="ic"><?=icon_svg('cash')?></span><span><strong>Transfer manual</strong><small class="muted" style="display:block;font-size:12px">Unggah bukti pembayaran untuk diverifikasi</small></span><span class="rd"><?=icon_svg('check')?></span></button>
      </div>
      <div id="wallet-note" class="flash <?=((float)$booking['deposit'] >= (float)$booking['total'])?'flash-success':'flash-warning'?>" style="margin:14px 0">
        <?=((float)$booking['deposit'] >= (float)$booking['total'])?'Saldo mencukupi untuk membayar pesanan ini.':'Saldo belum mencukupi. Kamu bisa top up atau memilih transfer manual.'?>
      </div>
      <div id="transfer-fields" hidden>
        <div class="flash flash-warning" style="margin:14px 0">Gunakan hanya rekening resmi yang diberikan pengelola. Detail rekening tidak dicantumkan di aplikasi ini.</div>
        <div class="field"><label for="proof">Bukti transfer (JPG, PNG, atau PDF)</label><input id="proof" type="file" name="proof" accept="image/jpeg,image/png,application/pdf"><span class="hint">Ukuran maksimal 5 MB. Bukti akan diperiksa admin.</span></div>
      </div>
      <button class="btn btn-gold lg block" type="submit" id="payment-submit" <?=$secondsLeft<=0?'disabled':''?>><span class="spin"></span><span class="lbl" data-pay-label>Bayar sekarang</span></button>
      <a class="btn btn-ghost block" href="my_tickets.php" style="margin-top:10px">Batalkan langkah pembayaran</a>
    </form>
  </aside>
</div>
<?php endif; ?>
<?php layout_end(); ?>
