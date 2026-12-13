<?php
require 'config.php';
$me = require_user();
$code = trim($_GET['code'] ?? '');
$q = $db->prepare("SELECT b.*,t.namaKai,t.kodeKai,t.asal,t.tujuan,t.tanggal_berangkat,t.jam_berangkat,t.jam_tiba
    FROM bookings b JOIN train t ON t.id=b.train_id WHERE b.booking_code=? AND b.customer_id=? AND b.status='PAID'");
$q->bind_param('si', $code, $me['id']); $q->execute();
$booking = $q->get_result()->fetch_assoc();
if (!$booking) { flash('error', 'E-tiket tidak ditemukan atau pembayaran belum lunas.'); go('my_tickets.php'); }
$p = $db->prepare('SELECT * FROM booking_passengers WHERE booking_id=? ORDER BY seat_code');
$p->bind_param('i', $booking['id']); $p->execute();
$passengers = $p->get_result()->fetch_all(MYSQLI_ASSOC);
$qrPayload = 'TIKETKERETA|'.$booking['booking_code'].'|'.$booking['tanggal_berangkat'].'|'.$booking['kodeKai'];
layout_start('Boarding pass','tickets');
?>
<div class="page-head"><div><div class="page-kicker">E-ticket · TiketKereta</div><h1>Boarding pass</h1><p>Tunjukkan tiket elektronik ini saat pemeriksaan sebelum keberangkatan.</p></div><span class="badge b-ok"><?=icon_svg('check','s')?>Lunas</span></div>
<article class="bpass">
  <div class="bp-main">
    <header class="bp-head"><div class="row"><span class="brand-mark" style="background:var(--gold);color:var(--navy)"><?=icon_svg('train','l')?></span><div><strong style="font-size:17px">Tiket<b style="color:var(--gold)">Kereta</b></strong><small style="display:block;color:#b9c9e8">BOARDING PASS</small></div></div><span class="badge b-ok" style="background:#0e9f6e33;color:#5be0ae">LUNAS</span></header>
  <div class="bp-body">
    <div class="bp-route">
      <div><div class="c" style="font-size:clamp(26px,4vw,42px)"><?=e(mb_strtoupper($booking['asal']))?></div><small><?=e($booking['asal'])?></small></div>
      <div style="color:var(--rail)"><?=icon_svg('train','l')?></div>
      <div class="r"><div class="c" style="font-size:clamp(26px,4vw,42px)"><?=e(mb_strtoupper($booking['tujuan']))?></div><small><?=e($booking['tujuan'])?></small></div>
    </div>
    <div class="bp-grid">
      <div><small>Kereta</small><b><?=e($booking['namaKai'])?></b></div>
      <div><small>Kode kereta</small><b><?=e($booking['kodeKai'])?></b></div>
      <div><small>Tanggal</small><b><?=e(date('d M Y',strtotime($booking['tanggal_berangkat'])))?></b></div>
      <div><small>Keberangkatan</small><b><?=e(substr($booking['jam_berangkat'],0,5))?></b></div>
      <div><small>Kedatangan</small><b><?=e(substr($booking['jam_tiba'],0,5))?></b></div>
      <div><small>Kode booking</small><b><?=e($booking['booking_code'])?></b></div>
      <div><small>Jumlah penumpang</small><b><?=number_format(count($passengers))?> orang</b></div>
      <div><small>Total dibayar</small><b><?=rupiah($booking['total'])?></b></div>
    </div>
    <div style="margin-top:22px;border-top:1px dashed var(--line);padding-top:16px">
      <h3 style="font-size:15px;margin-bottom:10px">Data penumpang</h3>
      <?php foreach($passengers as $person):
        $identity=(string)($person['identity_number']??'');
        $masked=$identity!==''?(str_repeat('•',max(0,strlen($identity)-4)).substr($identity,-4)):'Tidak dicantumkan';
      ?>
      <div class="row between" style="padding:9px 0;border-top:1px solid var(--line);gap:12px"><div><strong><?=e($person['passenger_name'])?></strong><small class="muted" style="display:block;font-size:12px">Identitas: <?=e($masked)?></small></div><span class="seatchip">Kursi <?=e($person['seat_code'])?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
  <aside class="bp-stub">
    <div id="ticket-qr" class="qr" data-qr-payload="<?=e($qrPayload)?>"></div>
    <div><small class="muted" style="font-weight:700">KODE PESANAN</small><div class="code"><?=e($booking['booking_code'])?></div></div>
    <small class="muted">QR memuat kode tiket. Simpan boarding pass ini sebelum menuju stasiun.</small>
  </aside>
</article>
<div class="ticket-actions" style="max-width:860px;margin:18px auto 0;justify-content:flex-end"><button class="btn btn-primary" type="button" onclick="window.print()"><?=icon_svg('dl','s')?>Unduh / cetak PDF</button><a class="btn btn-ghost" href="my_tickets.php">Kembali ke tiket saya</a></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" referrerpolicy="no-referrer"></script>
<script>
(() => {
  const box = document.getElementById('ticket-qr');
  if (!box) return;
  const payload = box.dataset.qrPayload || '';
  if (window.QRCode) {
    box.classList.remove('qr');
    box.style.width = '170px'; box.style.height = '170px'; box.style.padding = '10px';
    new QRCode(box, { text: payload, width: 150, height: 150, colorDark: '#0d2142', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
  } else {
    box.innerHTML = '<span>QR tidak dapat dimuat.<br>Gunakan kode booking di atas.</span>';
    box.classList.add('qr-fallback');
  }
})();
</script>
<style>
@media print {
  body{background:#fff!important;color:#0d2142!important}
  .topbar,.tabbar,.footer,.page-head,.ticket-actions{display:none!important}
  .wrap{max-width:none!important;padding:0!important}
  .bpass{box-shadow:none!important;border:1px solid #dce2ec!important;max-width:100%!important;break-inside:avoid}
  .bp-head{-webkit-print-color-adjust:exact;print-color-adjust:exact}
}
</style>
<?php layout_end(); ?>
