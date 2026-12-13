<?php
require 'config.php';
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$date = $_GET['date'] ?? date('Y-m-d');
$passengers = max(1, min(5, (int)($_GET['passengers'] ?? 1)));
$sort = $_GET['sort'] ?? 'earliest';
if (!in_array($sort, ['cheapest','fastest','earliest'], true)) $sort = 'earliest';
$validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;
if (!$validDate) $date = date('Y-m-d');
$trains = [];
if ($from !== '' && $to !== '' && $from !== $to && $date >= date('Y-m-d')) {
    $sql = "SELECT t.*,
        GREATEST(0,30-COALESCE((SELECT SUM(b.passenger_count) FROM bookings b WHERE b.train_id=t.id AND b.status IN ('PENDING','PAID') AND (b.status='PAID' OR b.expires_at>NOW())),0)
        -COALESCE((SELECT SUM(oldt.jumlah_tiket) FROM ticket oldt WHERE oldt.train_id=t.id AND oldt.status_pembayaran IN ('BELUM BAYAR','LUNAS')),0)) seats_left
        FROM train t WHERE t.asal LIKE CONCAT('%',?,'%') AND t.tujuan LIKE CONCAT('%',?,'%')
        AND t.tanggal_berangkat=? AND t.tanggal_berangkat>=CURDATE() ORDER BY t.jam_berangkat";
    $q = $db->prepare($sql);
    $q->bind_param('sss', $from, $to, $date);
    $q->execute();
    $trains = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $trains = array_values(array_filter($trains, fn($item) => (int)$item['seats_left'] >= $passengers));
    if ($sort === 'cheapest') {
        usort($trains, fn($a,$b) => (float)$a['harga'] <=> (float)$b['harga']);
    } elseif ($sort === 'fastest') {
        $duration = static function($row) {
            $start = strtotime($row['tanggal_berangkat'].' '.$row['jam_berangkat']);
            $end = strtotime($row['tanggal_berangkat'].' '.$row['jam_tiba']);
            if ($end < $start) $end += 86400;
            return $end - $start;
        };
        usort($trains, fn($a,$b) => $duration($a) <=> $duration($b));
    }
}
$selectedDate = new DateTimeImmutable($date);
$firstDay = $selectedDate->modify('-3 days');
$today = new DateTimeImmutable('today');
if ($firstDay < $today) $firstDay = $today;
$days = [];
for ($i=0; $i<7; $i++) $days[] = $firstDay->modify('+'.$i.' days');
$baseParams = ['from'=>$from,'to'=>$to,'passengers'=>$passengers];
layout_start('Hasil pencarian', 'results');
?>
<div class="page-head">
  <div><div class="page-kicker">Hasil pencarian</div><h1><?=e($from ?: 'Stasiun asal')?> → <?=e($to ?: 'Stasiun tujuan')?></h1><p><?=e(date('l, d F Y',strtotime($date)))?> · <?=$passengers?> penumpang</p></div>
  <a class="btn btn-ghost" href="index.php#search-form"><?=icon_svg('edit','s')?>Ubah pencarian</a>
</div>
<?php if($from==='' || $to==='' || $from===$to): ?>
  <div class="card trip-empty"><h2>Lengkapi rute perjalanan</h2><p class="muted">Pilih stasiun asal dan tujuan yang berbeda untuk melihat jadwal kereta.</p><a class="btn btn-primary" href="index.php#search-form">Kembali ke pencarian</a></div>
<?php elseif($date < date('Y-m-d')): ?>
  <div class="card trip-empty"><h2>Tanggal sudah berlalu</h2><p class="muted">Pilih tanggal hari ini atau tanggal berikutnya.</p><a class="btn btn-primary" href="index.php#search-form">Ubah tanggal</a></div>
<?php else: ?>
<div class="days" aria-label="Pilih tanggal keberangkatan">
  <?php foreach($days as $day): $dayValue=$day->format('Y-m-d'); $dayName=['Min','Sen','Sel','Rab','Kam','Jum','Sab'][(int)$day->format('w')]; ?>
    <a class="day <?=$dayValue===$date?'on':''?>" href="search.php?<?=e(http_build_query($baseParams+['date'=>$dayValue,'sort'=>$sort]))?>"><small><?=$dayName?></small><b><?=$day->format('d')?></b></a>
  <?php endforeach; ?>
</div>
<div class="row between" style="margin-bottom:16px;flex-wrap:wrap;gap:10px">
  <div class="pill" aria-label="Urutkan jadwal">
    <a class="<?=$sort==='cheapest'?'on':''?>" href="search.php?<?=e(http_build_query($baseParams+['date'=>$date,'sort'=>'cheapest']))?>"><?=icon_svg('tag','s')?>Termurah</a>
    <a class="<?=$sort==='fastest'?'on':''?>" href="search.php?<?=e(http_build_query($baseParams+['date'=>$date,'sort'=>'fastest']))?>"><?=icon_svg('clock','s')?>Tercepat</a>
    <a class="<?=$sort==='earliest'?'on':''?>" href="search.php?<?=e(http_build_query($baseParams+['date'=>$date,'sort'=>'earliest']))?>">Paling pagi</a>
  </div>
  <span class="muted" style="font-weight:700"><?=count($trains)?> jadwal tersedia</span>
</div>
<?php if(!$trains): ?>
  <div class="card trip-empty"><div class="ic" style="width:56px;height:56px;border-radius:17px;background:var(--rail-soft);color:var(--rail);display:grid;place-items:center;margin:0 auto 14px"><?=icon_svg('search','l')?></div><h2>Belum ada jadwal yang cocok</h2><p class="muted">Tidak ditemukan keberangkatan dengan kursi yang cukup untuk <?= $passengers ?> penumpang pada tanggal ini. Coba tanggal atau rute lain.</p><a class="btn btn-primary" href="index.php#search-form">Cari perjalanan lain</a></div>
<?php else: foreach($trains as $train):
  $departure = new DateTimeImmutable($date.' '.$train['jam_berangkat']);
  $arrival = new DateTimeImmutable($date.' '.$train['jam_tiba']);
  if($arrival < $departure) $arrival = $arrival->modify('+1 day');
  $durationSeconds = $arrival->getTimestamp()-$departure->getTimestamp();
  $durationLabel = floor($durationSeconds/3600).'j '.floor(($durationSeconds%3600)/60).'m';
  $seatsLeft = (int)$train['seats_left'];
?>
<article class="trip">
  <div class="trip-main">
    <div class="row between" style="gap:12px;flex-wrap:wrap"><div><strong style="font-size:16px"><?=e($train['namaKai'])?></strong><div class="muted" style="font-size:12px;font-weight:700"><?=e($train['kodeKai'])?></div></div><span class="badge b-info"><?=e($train['tanggal_berangkat'])?></span></div>
    <div class="tl">
      <div><div class="t"><?=e(substr($train['jam_berangkat'],0,5))?></div><div class="st"><?=e($train['asal'])?></div></div>
      <div class="track"><i class="a"></i><i class="tr"><?=icon_svg('train','s')?></i><span class="dur"><?=$durationLabel?></span><i class="b"></i></div>
      <div style="text-align:right"><div class="t"><?=e(substr($train['jam_tiba'],0,5))?></div><div class="st"><?=e($train['tujuan'])?></div></div>
    </div>
    <div class="meta"><span><?=icon_svg('clock','s')?>Durasi <?=$durationLabel?></span><span><?=icon_svg('users','s')?><?=$seatsLeft?> kursi tersisa</span><span><?=icon_svg('shield','s')?>Pemesanan aman</span></div>
  </div>
  <aside class="trip-side">
    <div><div class="price"><?=rupiah($train['harga'])?><small>per penumpang</small></div><div class="seatbar <?=$seatsLeft<=5?'low':''?>"><i style="width:<?=max(0,min(100,(30-$seatsLeft)/30*100))?>%"></i></div><small class="muted"><?=$seatsLeft<=5?'Kursi terbatas':'Kursi tersedia'?></small></div>
    <a class="btn btn-gold" href="book.php?id=<?=(int)$train['id']?>"><?=icon_svg('ticket','s')?>Pilih kursi</a>
  </aside>
</article>
<?php endforeach; endif; ?>
<?php endif; ?>
<?php layout_end(); ?>
