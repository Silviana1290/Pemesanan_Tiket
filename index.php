<?php
require 'config.php';
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$date = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) $date = date('Y-m-d', strtotime('+1 day'));
$passengers = max(1, min(5, (int)($_GET['passengers'] ?? 1)));
$me = user();
$summary = null;
$recent = [];
if ($me && ($me['role'] ?? '') === 'customer') {
    $q = $db->prepare("SELECT deposit,
        (SELECT COUNT(*) FROM bookings WHERE customer_id=? AND status='PAID') paid_count,
        (SELECT COUNT(*) FROM bookings WHERE customer_id=? AND status='PENDING' AND expires_at>NOW()) pending_count
        FROM customer_users WHERE id=?");
    $q->bind_param('iii', $me['id'], $me['id'], $me['id']);
    $q->execute();
    $summary = $q->get_result()->fetch_assoc();
    $q = $db->prepare("SELECT b.booking_code,b.status,b.total,t.asal,t.tujuan,t.namaKai,t.tanggal_berangkat,t.jam_berangkat
        FROM bookings b JOIN train t ON t.id=b.train_id WHERE b.customer_id=? ORDER BY b.id DESC LIMIT 3");
    $q->bind_param('i', $me['id']);
    $q->execute();
    $recent = $q->get_result()->fetch_all(MYSQLI_ASSOC);
}
$boardQ = $db->query("SELECT t.*,
    GREATEST(0,30-COALESCE((SELECT SUM(b.passenger_count) FROM bookings b WHERE b.train_id=t.id AND b.status IN ('PENDING','PAID') AND (b.status='PAID' OR b.expires_at>NOW())),0)
    -COALESCE((SELECT SUM(oldt.jumlah_tiket) FROM ticket oldt WHERE oldt.train_id=t.id AND oldt.status_pembayaran IN ('BELUM BAYAR','LUNAS')),0)) seats_left
    FROM train t WHERE t.tanggal_berangkat>=CURDATE() ORDER BY t.tanggal_berangkat,t.jam_berangkat LIMIT 7");
$boardRows = $boardQ->fetch_all(MYSQLI_ASSOC);
layout_start('Beranda', 'home');
?>
<section class="hero">
  <div class="hero-l">
    <span class="badge b-info"><?=icon_svg('spark','s')?> <?=$me && ($me['role']??'')==='customer' ? 'Halo, '.e($me['name']) : 'Selamat datang di TiketKereta'?></span>
    <h1>Mau ke mana<br>hari ini?</h1>
    <p>Cari jadwal, pilih kursi, dan selesaikan pembayaran. Semua kebutuhan perjalanan ada dalam satu tempat.</p>
    <form class="ticketform" id="search-form" action="search.php" method="get">
      <div class="route">
        <div class="field"><label for="search-from">Dari</label><div class="input"><?=icon_svg('pin','s')?><input id="search-from" name="from" value="<?=e($from)?>" placeholder="Stasiun asal" required></div></div>
        <button type="button" class="swap" data-swap-route aria-label="Tukar stasiun asal dan tujuan"><?=icon_svg('swap')?></button>
        <div class="field"><label for="search-to">Ke</label><div class="input"><?=icon_svg('pin','s')?><input id="search-to" name="to" value="<?=e($to)?>" placeholder="Stasiun tujuan" required></div></div>
      </div>
      <div class="tf-row2">
        <div class="field"><label for="search-date">Tanggal berangkat</label><div class="input"><?=icon_svg('cal','s')?><input id="search-date" type="date" name="date" min="<?=date('Y-m-d')?>" value="<?=e($date)?>" required></div></div>
        <div class="field"><label for="search-passengers">Penumpang</label><div class="input"><?=icon_svg('users','s')?><select id="search-passengers" name="passengers"><?php for($n=1;$n<=5;$n++): ?><option value="<?=$n?>" <?=$passengers===$n?'selected':''?>><?=$n?> dewasa</option><?php endfor; ?></select></div></div>
      </div>
      <button class="btn btn-gold lg block" type="submit"><?=icon_svg('search')?>Cari kereta</button>
    </form>
  </div>
  <aside class="board" aria-label="Jadwal keberangkatan terdekat">
    <div class="board-h"><span>Jadwal keberangkatan terdekat</span><span class="live"><i></i>Jadwal tersedia</span></div>
    <?php if($boardRows): foreach($boardRows as $train):
      $dest = (string)$train['tujuan'];
      $query = http_build_query(['from'=>$train['asal'],'to'=>$dest,'date'=>$train['tanggal_berangkat'],'passengers'=>1]);
    ?>
      <a class="brow" href="search.php?<?=e($query)?>">
        <div><div class="flap w" data-t="<?=e(substr($train['jam_berangkat'],0,5))?>"></div><div class="nm"><?=e(date('d M',strtotime($train['tanggal_berangkat'])))?></div></div>
        <div><div class="flap sm" data-t="<?=e(mb_strtoupper(mb_substr($dest,0,14)))?>"></div><div class="nm"><?=e($train['namaKai'])?></div></div>
        <div class="pl flap w sm" data-t="<?=e($train['kodeKai'])?>"></div>
        <span class="stat <?=$train['seats_left']>5?'ok':($train['seats_left']>0?'late':'board')?>"><?=$train['seats_left']>0?((int)$train['seats_left'].' kursi'):'Penuh'?></span>
      </a>
    <?php endforeach; else: ?>
      <div class="no-data" style="color:#9fb4dc">Belum ada jadwal keberangkatan yang tersedia. Silakan periksa kembali nanti.</div>
    <?php endif; ?>
  </aside>
</section>

<?php if($summary): ?>
<div class="kpis">
  <div class="card kpi"><div class="ic"><?=icon_svg('wallet')?></div><div><small>Saldo dompet</small><div class="v"><?=rupiah($summary['deposit'])?></div></div></div>
  <div class="card kpi green"><div class="ic"><?=icon_svg('ticket')?></div><div><small>Tiket lunas</small><div class="v"><?=number_format((int)$summary['paid_count'])?> perjalanan</div></div></div>
  <div class="card kpi gold"><div class="ic"><?=icon_svg('clock')?></div><div><small>Menunggu pembayaran</small><div class="v"><?=number_format((int)$summary['pending_count'])?> pesanan</div></div></div>
</div>
<div class="sec-h"><h2>Pemesanan terbaru</h2><a href="my_tickets.php">Lihat semua <?=icon_svg('chev','s')?></a></div>
<?php if($recent): foreach($recent as $item):
  $target = $item['status']==='PAID' ? 'ticket.php?code='.urlencode($item['booking_code']) : 'payment.php?code='.urlencode($item['booking_code']);
?>
<a class="bk" href="<?=e($target)?>"><div class="ic"><?=icon_svg('train')?></div><div><b><?=e($item['asal'])?> → <?=e($item['tujuan'])?></b><small><?=e($item['namaKai'])?> · <?=e(date('d M Y',strtotime($item['tanggal_berangkat'])))?> · <?=e(substr($item['jam_berangkat'],0,5))?></small></div><?=status_badge($item['status'])?><b><?=rupiah($item['total'])?></b></a>
<?php endforeach; else: ?><div class="card no-data">Belum ada pemesanan. Cari jadwal untuk memulai perjalanan pertama kamu.</div><?php endif; ?>
<?php else: ?>
<div class="kpis">
  <div class="card kpi"><div class="ic"><?=icon_svg('search')?></div><div><small>Cari perjalanan</small><div class="v">Mudah & cepat</div></div></div>
  <div class="card kpi green"><div class="ic"><?=icon_svg('seat')?></div><div><small>Pilih kursi</small><div class="v">Sesuai pilihan</div></div></div>
  <div class="card kpi gold"><div class="ic"><?=icon_svg('qr')?></div><div><small>Tiket digital</small><div class="v">Siap ditunjukkan</div></div></div>
</div>
<?php endif; ?>

<div class="sec-h"><h2>Semua kebutuhan perjalanan</h2></div>
<div class="feature-grid">
  <a class="feature-card" href="#search-form"><div class="ic"><?=icon_svg('search')?></div><b>Cari jadwal</b><small>Bandingkan waktu keberangkatan.</small></a>
  <a class="feature-card" href="wallet.php"><div class="ic"><?=icon_svg('wallet')?></div><b>Dompet</b><small>Kelola saldo dan transaksi.</small></a>
  <a class="feature-card" href="my_tickets.php"><div class="ic"><?=icon_svg('ticket')?></div><b>Tiket saya</b><small>Akses status pemesanan.</small></a>
  <a class="feature-card" href="profile.php"><div class="ic"><?=icon_svg('user')?></div><b>Akun</b><small>Perbarui data profil kamu.</small></a>
</div>
<?php layout_end(); ?>
