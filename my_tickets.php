<?php
require 'config.php';
$me = require_user();
$expire = $db->prepare("UPDATE bookings SET status='EXPIRED' WHERE customer_id=? AND status='PENDING' AND expires_at<NOW()");
$expire->bind_param('i', $me['id']); $expire->execute();
$q = $db->prepare("SELECT b.*,t.namaKai,t.kodeKai,t.asal,t.tujuan,t.tanggal_berangkat,t.jam_berangkat,t.jam_tiba,
    (SELECT GROUP_CONCAT(CONCAT(bp.passenger_name,' (',bp.seat_code,')') ORDER BY bp.seat_code SEPARATOR ', ') FROM booking_passengers bp WHERE bp.booking_id=b.id) passengers
    FROM bookings b JOIN train t ON t.id=b.train_id WHERE b.customer_id=? ORDER BY b.id DESC");
$q->bind_param('i', $me['id']); $q->execute();
$allRows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
$filter = $_GET['status'] ?? 'all';
if (!in_array($filter,['all','active','pending','completed'],true)) $filter='all';
$rows = array_values(array_filter($allRows, static function($row) use ($filter) {
    if ($filter==='pending') return $row['status']==='PENDING';
    if ($filter==='active') return $row['status']==='PAID' && $row['tanggal_berangkat']>=date('Y-m-d');
    if ($filter==='completed') return in_array($row['status'],['EXPIRED','CANCELLED'],true) || ($row['status']==='PAID' && $row['tanggal_berangkat']<date('Y-m-d'));
    return true;
}));
$counts=[
 'all'=>count($allRows),
 'active'=>count(array_filter($allRows,fn($row)=>$row['status']==='PAID'&&$row['tanggal_berangkat']>=date('Y-m-d'))),
 'pending'=>count(array_filter($allRows,fn($row)=>$row['status']==='PENDING')),
 'completed'=>count(array_filter($allRows,fn($row)=>in_array($row['status'],['EXPIRED','CANCELLED'],true)||($row['status']==='PAID'&&$row['tanggal_berangkat']<date('Y-m-d')))),
];
layout_start('Tiket saya','tickets');
?>
<div class="page-head"><div><div class="page-kicker">Perjalanan kamu</div><h1>Tiket saya</h1><p>Kelola pemesanan, lanjutkan pembayaran, dan buka boarding pass.</p></div><a href="index.php#search-form" class="btn btn-gold"><?=icon_svg('plus','s')?>Pesan tiket</a></div>
<div class="tickets-tabs" role="tablist" aria-label="Filter status tiket">
  <a class="<?=$filter==='all'?'on':''?>" href="?status=all">Semua <span style="margin-left:5px"><?=$counts['all']?></span></a>
  <a class="<?=$filter==='active'?'on':''?>" href="?status=active">Aktif <span style="margin-left:5px"><?=$counts['active']?></span></a>
  <a class="<?=$filter==='pending'?'on':''?>" href="?status=pending">Menunggu <span style="margin-left:5px"><?=$counts['pending']?></span></a>
  <a class="<?=$filter==='completed'?'on':''?>" href="?status=completed">Selesai <span style="margin-left:5px"><?=$counts['completed']?></span></a>
</div>
<?php if(!$rows): ?>
  <div class="card trip-empty"><div class="ic" style="width:56px;height:56px;border-radius:17px;background:var(--rail-soft);color:var(--rail);display:grid;place-items:center;margin:0 auto 14px"><?=icon_svg('ticket','l')?></div><h2>Belum ada tiket pada kategori ini</h2><p class="muted">Pemesanan kamu akan muncul di sini setelah dibuat.</p><a class="btn btn-primary" href="index.php#search-form">Cari kereta</a></div>
<?php else: ?>
<div class="ticket-list">
<?php foreach($rows as $row):
  $label=$row['status'];
  $url=$row['status']==='PENDING'?'payment.php?code='.urlencode($row['booking_code']):($row['status']==='PAID'?'ticket.php?code='.urlencode($row['booking_code']):'');
?>
  <article class="ticket-row">
    <div>
      <div class="row" style="gap:9px;flex-wrap:wrap"><?=status_badge($label)?><span class="muted" style="font-size:12px;font-weight:700"><?=e($row['booking_code'])?></span></div>
      <h3><?=e($row['asal'])?> <span style="color:var(--rail)">→</span> <?=e($row['tujuan'])?></h3>
      <div class="meta"><span><?=icon_svg('train','s')?><?=e($row['namaKai'])?> (<?=e($row['kodeKai'])?>)</span><span><?=icon_svg('cal','s')?><?=e(date('d M Y',strtotime($row['tanggal_berangkat'])))?></span><span><?=icon_svg('clock','s')?><?=e(substr($row['jam_berangkat'],0,5))?> – <?=e(substr($row['jam_tiba'],0,5))?></span></div>
      <?php if($row['passengers']): ?><p class="muted" style="margin-top:8px;font-size:12px"><?=e($row['passengers'])?></p><?php endif; ?>
    </div>
    <div style="display:flex;flex-direction:column;align-items:flex-end;justify-content:space-between;gap:12px"><strong class="price" style="font-size:20px"><?=rupiah($row['total'])?></strong>
      <?php if($url): ?><a class="btn <?=$row['status']==='PENDING'?'btn-gold':'btn-primary'?>" href="<?=e($url)?>"><?=$row['status']==='PENDING'?'Bayar sekarang':'Lihat e-tiket'?> <?=icon_svg('arrow','s')?></a><?php else: ?><span class="muted" style="font-size:12px">Tidak ada tindakan tersedia</span><?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>
