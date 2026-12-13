<?php
require 'config.php';
require_admin();
$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$end) || $start>$end) {
    $start=date('Y-m-01'); $end=date('Y-m-d');
}
$q=$db->prepare("SELECT DATE(created_at) day,COUNT(*) bookings,SUM(CASE WHEN status='PAID' THEN total ELSE 0 END) revenue,SUM(CASE WHEN status='PAID' THEN passenger_count ELSE 0 END) passengers,SUM(CASE WHEN status='PAID' THEN 1 ELSE 0 END) paid FROM bookings WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY day DESC");
$q->bind_param('ss',$start,$end);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);
if(($_GET['export']??'')==='csv'){
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="laporan-tiketkereta-'.$start.'-'.$end.'.csv"');
    $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Tanggal','Jumlah booking','Booking lunas','Penumpang lunas','Pendapatan']);
    foreach($rows as $row)fputcsv($out,[$row['day'],$row['bookings'],$row['paid'],$row['passengers'],$row['revenue']]);
    fclose($out);exit;
}
$totalRevenue=array_sum(array_column($rows,'revenue'));
$totalBookings=array_sum(array_column($rows,'bookings'));
$totalPaid=array_sum(array_column($rows,'paid'));
$totalPassengers=array_sum(array_column($rows,'passengers'));
layout_start('Laporan transaksi','reports');
?>
<div class="admin-page-head"><div><div class="page-kicker">Analitik penjualan</div><h1>Laporan transaksi</h1><p>Ringkasan pemesanan dan pendapatan pada periode terpilih.</p></div><a class="btn btn-ghost" href="admin.php"><?=icon_svg('arrow','s')?>Dashboard</a></div>
<form method="get" class="admin-panel report-filter">
  <div class="field"><label for="report-start">Dari tanggal</label><input id="report-start" type="date" name="start" value="<?=e($start)?>" required></div>
  <div class="field"><label for="report-end">Sampai tanggal</label><input id="report-end" type="date" name="end" value="<?=e($end)?>" required></div>
  <button class="btn btn-primary" type="submit"><?=icon_svg('filter','s')?>Tampilkan</button>
  <a class="btn btn-gold" href="?<?=e(http_build_query(['start'=>$start,'end'=>$end,'export'=>'csv']))?>"><?=icon_svg('dl','s')?>Ekspor CSV</a>
</form>
<div class="report-metrics">
  <article class="stat-c"><small><?=icon_svg('wallet','s')?>Pendapatan lunas</small><div class="v"><?=rupiah($totalRevenue)?></div></article>
  <article class="stat-c"><small><?=icon_svg('ticket','s')?>Booking lunas</small><div class="v"><?=number_format($totalPaid)?></div></article>
  <article class="stat-c"><small><?=icon_svg('users','s')?>Penumpang lunas</small><div class="v"><?=number_format($totalPassengers)?></div></article>
</div>
<section class="card">
  <div class="row between" style="margin-bottom:14px"><h2>Rincian harian</h2><span class="badge b-info"><?=e(date('d M Y',strtotime($start)))?> – <?=e(date('d M Y',strtotime($end)))?></span></div>
  <?php if(!$rows): ?><div class="no-data">Tidak ada transaksi pada periode ini.</div><?php else: ?>
  <div class="table-wrap"><table class="t"><thead><tr><th>Tanggal</th><th>Total booking</th><th>Booking lunas</th><th>Penumpang</th><th>Pendapatan</th></tr></thead><tbody>
  <?php foreach($rows as $row): ?><tr><td><?=e(date('d M Y',strtotime($row['day'])))?></td><td><?=number_format($row['bookings'])?></td><td><?=number_format($row['paid'])?></td><td><?=number_format($row['passengers'])?></td><td><strong><?=rupiah($row['revenue'])?></strong></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php layout_end(); ?>
