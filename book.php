<?php
require 'config.php';
$me = require_user();
$id = (int)($_GET['id'] ?? $_POST['train_id'] ?? 0);
$q = $db->prepare('SELECT * FROM train WHERE id=? AND tanggal_berangkat>=CURDATE()');
$q->bind_param('i', $id);
$q->execute();
$train = $q->get_result()->fetch_assoc();
if (!$train) { flash('error', 'Jadwal tidak ditemukan atau tanggal keberangkatan sudah lewat.'); go('index.php'); }

$used = [];
$loadUsed = static function() use ($db, $id): array {
    $q = $db->prepare("SELECT bp.seat_code FROM booking_passengers bp JOIN bookings b ON b.id=bp.booking_id WHERE b.train_id=? AND b.status IN ('PENDING','PAID') AND (b.status='PAID' OR b.expires_at>NOW())");
    $q->bind_param('i', $id); $q->execute();
    $modern = array_column($q->get_result()->fetch_all(MYSQLI_ASSOC), 'seat_code');
    $old = $db->prepare("SELECT kursi FROM ticket WHERE train_id=? AND status_pembayaran IN ('BELUM BAYAR','LUNAS')");
    $old->bind_param('i', $id); $old->execute();
    return array_values(array_unique(array_merge($modern, array_column($old->get_result()->fetch_all(MYSQLI_ASSOC), 'kursi'))));
};
$used = $loadUsed();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $seats = array_values(array_unique(array_filter($_POST['seats'] ?? [], static fn($seat) => is_string($seat) && preg_match('/^[A-F][1-5]$/', $seat))));
    sort($seats, SORT_NATURAL);
    $names = $_POST['passenger_name'] ?? [];
    $identities = $_POST['identity_number'] ?? [];
    if (!$seats || count($seats) > 5 || count($seats) !== count($names)) {
        flash('error', 'Pilih 1–5 kursi dan lengkapi nama setiap penumpang.');
        go('book.php?id='.$id);
    }

    $db->begin_transaction();
    try {
        $lock = $db->prepare('SELECT id FROM train WHERE id=? FOR UPDATE');
        $lock->bind_param('i', $id); $lock->execute();
        $usedNow = $loadUsed();
        foreach ($seats as $seat) {
            if (in_array($seat, $usedNow, true)) throw new Exception('Kursi '.$seat.' baru saja dipesan pelanggan lain. Silakan pilih kursi berbeda.');
        }

        $capacity = $db->prepare("SELECT
            COALESCE((SELECT SUM(passenger_count) FROM bookings WHERE train_id=? AND status IN ('PENDING','PAID') AND (status='PAID' OR expires_at>NOW())),0)
            + COALESCE((SELECT SUM(jumlah_tiket) FROM ticket WHERE train_id=? AND status_pembayaran IN ('BELUM BAYAR','LUNAS')),0) booked");
        $capacity->bind_param('ii', $id, $id); $capacity->execute();
        $booked = (int)$capacity->get_result()->fetch_assoc()['booked'];
        if ($booked + count($seats) > 30) throw new Exception('Kapasitas kereta tidak mencukupi untuk jumlah kursi tersebut.');

        $subtotal = count($seats) * (float)$train['harga'];
        $promo = strtoupper(trim($_POST['promo_code'] ?? ''));
        $discount = 0.0;
        if ($promo !== '') {
            $promoQuery = $db->prepare("SELECT * FROM promo_codes WHERE code=? AND is_active=1 AND starts_at<=NOW() AND ends_at>=NOW() AND used_count<quota AND ? >= min_purchase LIMIT 1");
            $promoQuery->bind_param('sd', $promo, $subtotal); $promoQuery->execute();
            $promoRow = $promoQuery->get_result()->fetch_assoc();
            if (!$promoRow) throw new Exception('Kode promo tidak aktif, kuota habis, atau belum memenuhi minimal pembelian.');
            $discount = $promoRow['discount_type'] === 'PERCENT'
                ? $subtotal * ((float)$promoRow['discount_value'] / 100)
                : (float)$promoRow['discount_value'];
            if ($promoRow['max_discount'] !== null) $discount = min($discount, (float)$promoRow['max_discount']);
            $discount = min($discount, $subtotal);
        }
        $total = max(0, $subtotal - $discount);
        $bookingCode = 'TK'.date('ymd').strtoupper(bin2hex(random_bytes(3)));
        $expiresAt = date('Y-m-d H:i:s', time() + 15 * 60);
        $passengerCount = count($seats);
        $insert = $db->prepare("INSERT INTO bookings(booking_code,customer_id,train_id,passenger_count,subtotal,discount,total,promo_code,status,expires_at) VALUES(?,?,?,?,?,?,?,?,'PENDING',?)");
        $insert->bind_param('siiidddss', $bookingCode, $me['id'], $id, $passengerCount, $subtotal, $discount, $total, $promo, $expiresAt);
        $insert->execute();
        $bookingId = $db->insert_id;

        $passengerInsert = $db->prepare('INSERT INTO booking_passengers(booking_id,passenger_name,identity_number,seat_code) VALUES(?,?,?,?)');
        foreach ($seats as $index => $seat) {
            $name = trim((string)($names[$index] ?? ''));
            $identity = trim((string)($identities[$index] ?? ''));
            if (mb_strlen($name) < 2) throw new Exception('Nama penumpang untuk kursi '.$seat.' wajib diisi dengan benar.');
            $passengerInsert->bind_param('isss', $bookingId, $name, $identity, $seat);
            $passengerInsert->execute();
        }
        if ($promo !== '') {
            $promoUpdate = $db->prepare('UPDATE promo_codes SET used_count=used_count+1 WHERE code=? AND used_count<quota');
            $promoUpdate->bind_param('s', $promo); $promoUpdate->execute();
            if ($promoUpdate->affected_rows !== 1) throw new Exception('Kuota kode promo baru saja habis.');
        }
        $db->commit();
        $_SESSION['last_booking'] = $bookingCode;
        go('payment.php?code='.urlencode($bookingCode));
    } catch (Throwable $error) {
        $db->rollback();
        flash('error', $error->getMessage());
        go('book.php?id='.$id);
    }
}

$departureDate = date('d M Y', strtotime($train['tanggal_berangkat']));
layout_start('Pilih kursi');
?>
<div class="page-head">
  <div><div class="page-kicker">Langkah 1 dari 3 · Pemesanan</div><h1>Pilih kursi perjalanan</h1><p><?=e($train['namaKai'])?> · <?=e($departureDate)?> · <?=e(substr($train['jam_berangkat'],0,5))?></p></div>
  <span class="badge b-info"><?=rupiah($train['harga'])?> / kursi</span>
</div>
<div class="steps"><span class="s on"><i>1</i>Pilih kursi</span><span class="line"></span><span class="s"><i>2</i>Pembayaran</span><span class="line"></span><span class="s"><i>3</i>E-tiket</span></div>
<form method="post" data-booking-form data-price="<?=e($train['harga'])?>" data-promo-endpoint="promo_validate.php">
  <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
  <input type="hidden" name="train_id" value="<?=$id?>">
  <div id="selected-seat-inputs"></div>
  <div class="booking-layout">
    <div>
      <section class="coach">
        <div class="coach-h"><div><span class="page-kicker">Denah gerbong</span><h2 style="margin-top:4px">Pilih kursi favoritmu</h2><p class="muted" style="font-size:13px">Susunan A–F · Maksimal 5 kursi per pesanan</p></div><span class="badge b-info"><?=30-count($used)?> kursi tersisa</span></div>
        <div class="legend"><span><i style="background:var(--card);border:2px solid var(--line)"></i>Tersedia</span><span><i style="background:var(--gold);border:2px solid var(--gold-deep)"></i>Dipilih</span><span><i style="background:repeating-linear-gradient(45deg,var(--line) 0 4px,transparent 4px 8px)"></i>Terisi</span></div>
        <div class="cols" id="seatgrid">
          <?php for($row=1;$row<=5;$row++): ?>
            <span class="lab"><?=$row?></span>
            <?php foreach(['A','B','C'] as $column): $seat=$column.$row; $taken=in_array($seat,$used,true); ?>
              <button type="button" class="seat <?=$taken?'taken':''?>" data-seat="<?=$seat?>" aria-label="Kursi <?=$seat?>" aria-pressed="false" <?=$taken?'disabled':''?>><?=$seat?></button>
            <?php endforeach; ?>
            <span class="aisle"><?=$row===3?'LORONG':''?></span>
            <?php foreach(['D','E','F'] as $column): $seat=$column.$row; $taken=in_array($seat,$used,true); ?>
              <button type="button" class="seat <?=$taken?'taken':''?>" data-seat="<?=$seat?>" aria-label="Kursi <?=$seat?>" aria-pressed="false" <?=$taken?'disabled':''?>><?=$seat?></button>
            <?php endforeach; ?>
          <?php endfor; ?>
        </div>
        <div class="selected-seats" id="booking-selected-chips"></div>
      </section>
      <div id="paxwrap"></div>
    </div>
    <aside class="card booking-summary sticky">
      <div class="booking-section-title"><h2>Ringkasan pesanan</h2><?=icon_svg('ticket','l')?></div>
      <p class="muted" style="font-size:13px"><?=e($train['asal'])?> → <?=e($train['tujuan'])?></p>
      <div class="sum-line"><span class="muted">Pilihan kursi</span><strong id="booking-selected">Belum ada kursi dipilih</strong></div>
      <div class="sum-line"><span class="muted">Subtotal</span><strong id="booking-subtotal"><?=rupiah(0)?></strong></div>
      <div class="sum-line"><span class="muted">Diskon</span><strong id="booking-discount" class="plus">− <?=rupiah(0)?></strong></div>
      <div class="field" style="margin-top:16px"><label for="promo-code">Kode promo</label><div class="promo"><div class="input"><?=icon_svg('tag','s')?><input id="promo-code" name="promo_code" placeholder="Masukkan kode promo" autocomplete="off"></div><button type="button" class="btn btn-ghost" id="promo-apply">Pakai</button></div><span class="input-help" id="promo-message">Promo akan diperiksa dari database saat diterapkan.</span></div>
      <div class="sum-line tot"><span>Total</span><span id="booking-total"><?=rupiah(0)?></span></div>
      <button class="btn btn-gold lg block" type="submit" id="booking-submit" disabled><?=icon_svg('arrow')?>Lanjut ke pembayaran</button>
      <p class="input-help" style="text-align:center;margin-top:10px">Pesanan akan ditahan selama 15 menit setelah dibuat.</p>
    </aside>
  </div>
</form>
<?php layout_end(); ?>
