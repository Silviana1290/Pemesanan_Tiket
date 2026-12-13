<?php
require 'config.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $started = false;
    try {
        if ($action === 'train') {
            $code=trim($_POST['code']??''); $name=trim($_POST['name']??'');
            $from=trim($_POST['from']??''); $to=trim($_POST['to']??'');
            $price=(float)($_POST['price']??0); $date=$_POST['date']??'';
            $depart=$_POST['depart']??''; $arrive=$_POST['arrive']??'';
            if(!$code||!$name||!$from||!$to||$from===$to||$price<=0||$date<date('Y-m-d')||!$depart||!$arrive) throw new Exception('Periksa kembali jadwal. Semua kolom wajib diisi dan harga harus lebih dari nol.');
            $q=$db->prepare("INSERT INTO train(kodeKai,namaKai,asal,tujuan,harga,tanggal_berangkat,jam_berangkat,jam_tiba,status,jumlah) VALUES(?,?,?,?,?,?,?,?,'Tersedia',0)");
            $q->bind_param('ssssssss',$code,$name,$from,$to,$price,$date,$depart,$arrive); $q->execute();
            flash('success','Jadwal kereta berhasil ditambahkan.');
        } elseif ($action === 'update_train' || $action === 'delete_train') {
            $trainId=(int)($_POST['train_id']??0); if($trainId<1) throw new Exception('Jadwal tidak valid.');
            $used=$db->prepare('SELECT (SELECT COUNT(*) FROM bookings WHERE train_id=?) + (SELECT COUNT(*) FROM ticket WHERE train_id=?) AS n');
            $used->bind_param('ii',$trainId,$trainId); $used->execute();
            if((int)$used->get_result()->fetch_assoc()['n']>0) throw new Exception('Jadwal sudah memiliki riwayat tiket/pemesanan sehingga tidak dapat diubah atau dihapus.');
            if($action==='update_train'){
                $code=trim($_POST['code']??'');$name=trim($_POST['name']??'');$from=trim($_POST['from']??'');$to=trim($_POST['to']??'');
                $price=(float)($_POST['price']??0);$date=$_POST['date']??'';$depart=$_POST['depart']??'';$arrive=$_POST['arrive']??'';
                if(!$code||!$name||!$from||!$to||$from===$to||$price<=0||$date<date('Y-m-d')||!$depart||!$arrive) throw new Exception('Data jadwal tidak valid.');
                $q=$db->prepare('UPDATE train SET kodeKai=?,namaKai=?,asal=?,tujuan=?,harga=?,tanggal_berangkat=?,jam_berangkat=?,jam_tiba=? WHERE id=?');
                $q->bind_param('ssssdsssi',$code,$name,$from,$to,$price,$date,$depart,$arrive,$trainId);$q->execute();
                flash('success','Jadwal berhasil diperbarui.');
            }else{
                $q=$db->prepare('DELETE FROM train WHERE id=?');$q->bind_param('i',$trainId);$q->execute();flash('success','Jadwal berhasil dihapus.');
            }
        } elseif ($action === 'approve_topup' || $action === 'reject_topup') {
            $transactionId=(int)($_POST['transaction_id']??0);$db->begin_transaction();$started=true;
            $q=$db->prepare("SELECT * FROM wallet_transactions WHERE id=? AND type='TOPUP' AND status='PENDING' FOR UPDATE");
            $q->bind_param('i',$transactionId);$q->execute();$tx=$q->get_result()->fetch_assoc();
            if(!$tx) throw new Exception('Permintaan top up tidak ditemukan atau sudah diproses.');
            $status=$action==='approve_topup'?'SUCCESS':'REJECTED';
            if($status==='SUCCESS'){
                $u=$db->prepare('UPDATE customer_users SET deposit=deposit+? WHERE id=?');$u->bind_param('di',$tx['amount'],$tx['customer_id']);$u->execute();
            }
            $u=$db->prepare('UPDATE wallet_transactions SET status=? WHERE id=?');$u->bind_param('si',$status,$transactionId);$u->execute();
            $db->commit();$started=false;
            flash('success',$status==='SUCCESS'?'Top up disetujui dan saldo pelanggan diperbarui.':'Permintaan top up ditolak.');
        } elseif ($action === 'approve_payment' || $action === 'reject_payment') {
            $paymentId=(int)($_POST['payment_id']??0);$db->begin_transaction();$started=true;
            $q=$db->prepare("SELECT p.*,b.status booking_status,b.expires_at,b.id booking_id FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE p.id=? AND p.method='TRANSFER_MANUAL' AND p.status='PENDING' FOR UPDATE");
            $q->bind_param('i',$paymentId);$q->execute();$payment=$q->get_result()->fetch_assoc();
            if(!$payment) throw new Exception('Bukti pembayaran tidak ditemukan atau sudah diproses.');
            if($action==='approve_payment'){
                if($payment['booking_status']!=='PENDING'||strtotime($payment['expires_at'])<=time()) throw new Exception('Pesanan sudah kedaluwarsa. Pembayaran manual tidak dapat disetujui.');
                $p=$db->prepare("UPDATE payments SET status='SUCCESS' WHERE id=? AND status='PENDING'");$p->bind_param('i',$paymentId);$p->execute();
                $b=$db->prepare("UPDATE bookings SET status='PAID' WHERE id=? AND status='PENDING'");$b->bind_param('i',$payment['booking_id']);$b->execute();
                if($b->affected_rows!==1) throw new Exception('Status pemesanan berubah sebelum pembayaran disetujui.');
                $message='Pembayaran transfer disetujui. E-tiket pelanggan sudah aktif.';
            }else{
                $p=$db->prepare("UPDATE payments SET status='REJECTED' WHERE id=? AND status='PENDING'");$p->bind_param('i',$paymentId);$p->execute();
                $message='Bukti transfer ditolak. Pelanggan dapat mengirim ulang selama batas pembayaran belum habis.';
            }
            $db->commit();$started=false;flash('success',$message);
        } elseif ($action === 'promo') {
            $code=strtoupper(trim($_POST['code']??''));$type=($_POST['discount_type']??'')==='PERCENT'?'PERCENT':'FIXED';
            $value=(float)($_POST['discount_value']??0);$minimum=(float)($_POST['min_purchase']??0);$quota=(int)($_POST['quota']??0);
            $start=$_POST['starts_at']??'';$end=$_POST['ends_at']??'';
            if(!$code||$value<=0||$minimum<0||$quota<1||!$start||!$end||$end<=$start||($type==='PERCENT'&&$value>100)) throw new Exception('Data promo tidak valid. Diskon persentase maksimal 100%.');
            $q=$db->prepare('INSERT INTO promo_codes(code,discount_type,discount_value,min_purchase,quota,starts_at,ends_at) VALUES(?,?,?,?,?,?,?)');
            $q->bind_param('ssddiss',$code,$type,$value,$minimum,$quota,$start,$end);$q->execute();flash('success','Kode promo berhasil dibuat.');
        } else { throw new Exception('Aksi tidak dikenali.'); }
    } catch(Throwable $error) {
        if($started){try{$db->rollback();}catch(Throwable $ignored){}}
        flash('error',$error->getMessage());
    }
    go('admin.php');
}

$db->query("UPDATE bookings SET status='EXPIRED' WHERE status='PENDING' AND expires_at<NOW()");
$customers=(int)$db->query('SELECT COUNT(*) n FROM customer_users')->fetch_assoc()['n'];
$trainCount=(int)$db->query('SELECT COUNT(*) n FROM train')->fetch_assoc()['n'];
$sold=(int)$db->query("SELECT COALESCE(SUM(passenger_count),0) n FROM bookings WHERE status='PAID'")->fetch_assoc()['n'];
$revenue=(float)$db->query("SELECT COALESCE(SUM(total),0) n FROM bookings WHERE status='PAID'")->fetch_assoc()['n'];
$pendingTopups=$db->query("SELECT w.*,u.name,u.email FROM wallet_transactions w JOIN customer_users u ON u.id=w.customer_id WHERE w.type='TOPUP' AND w.status='PENDING' ORDER BY w.id DESC")->fetch_all(MYSQLI_ASSOC);
$pendingPayments=$db->query("SELECT p.*,b.booking_code,b.expires_at,u.name,u.email,t.asal,t.tujuan FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN customer_users u ON u.id=p.customer_id JOIN train t ON t.id=b.train_id WHERE p.method='TRANSFER_MANUAL' AND p.status='PENDING' ORDER BY p.id DESC")->fetch_all(MYSQLI_ASSOC);
$trains=$db->query('SELECT * FROM train ORDER BY tanggal_berangkat DESC,id DESC LIMIT 8')->fetch_all(MYSQLI_ASSOC);
$latest=$db->query('SELECT b.*,u.name,t.namaKai,t.asal,t.tujuan FROM bookings b JOIN customer_users u ON u.id=b.customer_id JOIN train t ON t.id=b.train_id ORDER BY b.id DESC LIMIT 8')->fetch_all(MYSQLI_ASSOC);
$promos=$db->query('SELECT * FROM promo_codes ORDER BY id DESC LIMIT 6')->fetch_all(MYSQLI_ASSOC);
$chartStart=new DateTimeImmutable('today -6 days');$chartMap=[];
for($i=0;$i<7;$i++){$key=$chartStart->modify('+'.$i.' days')->format('Y-m-d');$chartMap[$key]=0.0;}
$chartQuery=$db->prepare("SELECT DATE(created_at) day,COALESCE(SUM(total),0) revenue FROM bookings WHERE status='PAID' AND created_at>=? GROUP BY DATE(created_at)");
$chartFrom=$chartStart->format('Y-m-d 00:00:00');$chartQuery->bind_param('s',$chartFrom);$chartQuery->execute();
foreach($chartQuery->get_result()->fetch_all(MYSQLI_ASSOC) as $point){if(array_key_exists($point['day'],$chartMap))$chartMap[$point['day']]=(float)$point['revenue'];}
$chartMax=max(1,...array_values($chartMap));
layout_start('Dashboard admin','admin');
?>
<div class="admin-page-head">
  <div><div class="page-kicker">Control center</div><h1>Dashboard admin</h1><p>Pantau operasional dan tindak lanjuti transaksi TiketKereta.</p></div>
  <div class="admin-quick-actions"><a class="btn btn-gold" href="#form-jadwal"><?=icon_svg('plus','s')?>Tambah jadwal</a><a class="btn btn-ghost" href="admin_reports.php"><?=icon_svg('dl','s')?>Ekspor laporan</a></div>
</div>
<div class="adm-grid">
  <article class="stat-c"><small><?=icon_svg('wallet','s')?>Pendapatan lunas</small><div class="v"><?=rupiah($revenue)?></div><span class="trend" style="color:var(--ok)">Akumulasi pesanan PAID</span></article>
  <article class="stat-c"><small><?=icon_svg('ticket','s')?>Tiket terjual</small><div class="v"><?=number_format($sold)?></div><span class="trend muted">Jumlah penumpang lunas</span></article>
  <article class="stat-c"><small><?=icon_svg('users','s')?>Pelanggan</small><div class="v"><?=number_format($customers)?></div><span class="trend muted">Akun terdaftar</span></article>
  <article class="stat-c"><small><?=icon_svg('clock','s')?>Menunggu verifikasi</small><div class="v"><?=number_format(count($pendingTopups)+count($pendingPayments))?></div><span class="trend" style="color:var(--gold-deep)"><?=count($pendingPayments)?> transfer · <?=count($pendingTopups)?> top up</span></article>
</div>
<div class="two">
  <section class="card">
    <div class="row between"><h2>Pendapatan 7 hari terakhir</h2><span class="badge b-info">Rupiah</span></div>
    <div class="bars">
      <?php foreach($chartMap as $day=>$amount): $height=max(2,($amount/$chartMax)*100); ?>
        <div class="<?= $amount===$chartMax?'hi':'' ?>"><i style="--h:<?=$height?>%" title="<?=e(rupiah($amount))?>"></i><small><?=e(date('D',strtotime($day)))?></small></div>
      <?php endforeach; ?>
    </div>
    <p class="muted" style="font-size:12px;margin-top:12px">Grafik dihitung dari pemesanan berstatus lunas.</p>
  </section>
  <section class="card">
    <div class="row between"><h2>Ringkasan sistem</h2><span class="badge b-ok">Aktif</span></div>
    <div class="sum-line"><span class="muted">Jadwal terdaftar</span><strong><?=number_format($trainCount)?></strong></div>
    <div class="sum-line"><span class="muted">Permintaan top up</span><strong><?=number_format(count($pendingTopups))?></strong></div>
    <div class="sum-line"><span class="muted">Transfer menunggu</span><strong><?=number_format(count($pendingPayments))?></strong></div>
    <div class="sum-line"><span class="muted">Total transaksi lunas</span><strong><?=rupiah($revenue)?></strong></div>
    <a class="btn btn-primary block" href="admin_reports.php" style="margin-top:14px">Lihat laporan lengkap <?=icon_svg('arrow','s')?></a>
  </section>
</div>

<div class="sec-h"><h2>Verifikasi transaksi</h2></div>
<div class="admin-two-col">
  <section class="admin-panel">
    <div class="row between"><h2>Bukti transfer manual</h2><span class="badge b-wait"><?=count($pendingPayments)?> menunggu</span></div>
    <?php if(!$pendingPayments): ?><div class="no-data">Tidak ada bukti transfer yang menunggu pemeriksaan.</div><?php else: foreach($pendingPayments as $payment): ?>
      <article class="admin-list-row">
        <div class="who"><b><?=e($payment['name'])?></b><small><?=e($payment['booking_code'])?> · <?=e($payment['asal'])?> → <?=e($payment['tujuan'])?></small><small><?=e($payment['email'])?></small></div>
        <strong class="amount"><?=rupiah($payment['amount'])?></strong>
        <div class="admin-list-actions"><a class="btn btn-soft sm" href="view_payment_proof.php?id=<?=(int)$payment['id']?>" target="_blank" rel="noopener">Lihat bukti</a>
          <form method="post"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="payment_id" value="<?=(int)$payment['id']?>"><button class="btn btn-primary sm" name="action" value="approve_payment" type="submit">Setujui</button></form>
          <form method="post" onsubmit="return confirmAction('Tolak bukti pembayaran ini?')"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="payment_id" value="<?=(int)$payment['id']?>"><button class="btn btn-danger sm" name="action" value="reject_payment" type="submit">Tolak</button></form>
        </div>
      </article>
    <?php endforeach; endif; ?>
  </section>
  <section class="admin-panel">
    <div class="row between"><h2>Permintaan top up</h2><span class="badge b-wait"><?=count($pendingTopups)?> menunggu</span></div>
    <?php if(!$pendingTopups): ?><div class="no-data">Semua permintaan top up sudah diperiksa.</div><?php else: foreach($pendingTopups as $topup): ?>
      <article class="admin-list-row">
        <div class="who"><b><?=e($topup['name'])?></b><small><?=e($topup['reference_code'])?></small><small><?=e($topup['email'])?></small></div>
        <strong class="amount"><?=rupiah($topup['amount'])?></strong>
        <div class="admin-list-actions"><form method="post"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="transaction_id" value="<?=(int)$topup['id']?>"><button class="btn btn-primary sm" name="action" value="approve_topup">Setujui</button></form><form method="post" onsubmit="return confirmAction('Tolak permintaan top up ini?')"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="transaction_id" value="<?=(int)$topup['id']?>"><button class="btn btn-danger sm" name="action" value="reject_topup">Tolak</button></form></div>
      </article>
    <?php endforeach; endif; ?>
  </section>
</div>

<div class="sec-h"><h2>Operasional jadwal</h2></div>
<div class="admin-two-col">
  <section class="admin-panel" id="form-jadwal">
    <h2>Tambah jadwal kereta</h2>
    <form method="post" class="admin-form-grid" data-loading-form>
      <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="train">
      <div class="field"><label>Kode kereta</label><input name="code" placeholder="KA101" maxlength="20" required></div>
      <div class="field"><label>Nama kereta</label><input name="name" placeholder="Nama layanan kereta" required></div>
      <div class="field"><label>Stasiun asal</label><input name="from" placeholder="Stasiun asal" required></div>
      <div class="field"><label>Stasiun tujuan</label><input name="to" placeholder="Stasiun tujuan" required></div>
      <div class="field"><label>Harga tiket (Rp)</label><input type="number" name="price" min="1" step="1000" placeholder="150000" required></div>
      <div class="field"><label>Tanggal berangkat</label><input type="date" name="date" min="<?=date('Y-m-d')?>" required></div>
      <div class="field"><label>Jam berangkat</label><input type="time" name="depart" required></div>
      <div class="field"><label>Jam tiba</label><input type="time" name="arrive" required></div>
      <button class="btn btn-gold" type="submit"><span class="spin"></span><span class="lbl">Simpan jadwal</span></button>
    </form>
  </section>
  <section class="admin-panel">
    <h2>Jadwal terbaru</h2>
    <?php if(!$trains): ?><div class="no-data">Belum ada jadwal yang terdaftar.</div><?php else: ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Kereta / Rute</th><th>Berangkat</th><th>Harga</th><th>Kelola</th></tr></thead><tbody>
    <?php foreach($trains as $train): ?><tr>
      <td><b><?=e($train['namaKai'])?></b><small class="table-sub"><?=e($train['kodeKai'])?> · <?=e($train['asal'])?> → <?=e($train['tujuan'])?></small></td>
      <td><?=e(date('d M Y',strtotime($train['tanggal_berangkat'])))?><small class="table-sub"><?=e(substr($train['jam_berangkat'],0,5))?> – <?=e(substr($train['jam_tiba'],0,5))?></small></td>
      <td><b><?=rupiah($train['harga'])?></b></td>
      <td><details class="manage-details"><summary>Kelola</summary><div class="manage-panel"><form method="post" class="admin-form-grid">
        <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="update_train"><input type="hidden" name="train_id" value="<?=(int)$train['id']?>">
        <div class="field"><label>Kode</label><input name="code" value="<?=e($train['kodeKai'])?>" required></div><div class="field"><label>Nama</label><input name="name" value="<?=e($train['namaKai'])?>" required></div>
        <div class="field"><label>Asal</label><input name="from" value="<?=e($train['asal'])?>" required></div><div class="field"><label>Tujuan</label><input name="to" value="<?=e($train['tujuan'])?>" required></div>
        <div class="field"><label>Harga</label><input type="number" name="price" value="<?=e($train['harga'])?>" min="1" required></div><div class="field"><label>Tanggal</label><input type="date" name="date" value="<?=e($train['tanggal_berangkat'])?>" required></div>
        <div class="field"><label>Berangkat</label><input type="time" name="depart" value="<?=e($train['jam_berangkat'])?>" required></div><div class="field"><label>Tiba</label><input type="time" name="arrive" value="<?=e($train['jam_tiba'])?>" required></div>
        <button class="btn btn-primary">Simpan perubahan</button></form>
        <form method="post" onsubmit="return confirmAction('Hapus jadwal ini?')"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete_train"><input type="hidden" name="train_id" value="<?=(int)$train['id']?>"><button class="btn btn-danger sm">Hapus jadwal</button></form>
      </div></details></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
</div>

<div class="sec-h"><h2>Kode promo</h2></div>
<div class="admin-two-col">
  <section class="admin-panel"><h2>Buat kode promo</h2><form method="post" class="admin-form-grid">
    <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="promo">
    <div class="field"><label>Kode promo</label><input name="code" placeholder="HEMAT20" required></div>
    <div class="field"><label>Jenis diskon</label><select name="discount_type"><option value="PERCENT">Persentase (%)</option><option value="FIXED">Potongan rupiah</option></select></div>
    <div class="field"><label>Nilai diskon</label><input type="number" name="discount_value" min="1" step="1" required></div>
    <div class="field"><label>Minimal pembelian (Rp)</label><input type="number" name="min_purchase" min="0" value="0"></div>
    <div class="field"><label>Kuota penggunaan</label><input type="number" name="quota" min="1" value="100" required></div>
    <div class="field"><label>Mulai promo</label><input type="datetime-local" name="starts_at" required></div>
    <div class="field"><label>Akhir promo</label><input type="datetime-local" name="ends_at" required></div>
    <button class="btn btn-gold">Simpan kode promo</button>
  </form></section>
  <section class="admin-panel"><h2>Promo terbaru</h2><?php if(!$promos): ?><div class="no-data">Belum ada kode promo.</div><?php else: ?><div class="table-wrap"><table class="t"><thead><tr><th>Kode</th><th>Diskon</th><th>Kuota</th><th>Status</th></tr></thead><tbody><?php foreach($promos as $promo): $active=(int)$promo['is_active']===1 && (int)$promo['used_count']<(int)$promo['quota'] && strtotime($promo['ends_at'])>=time() && strtotime($promo['starts_at'])<=time(); ?><tr><td><b><?=e($promo['code'])?></b></td><td><?=e($promo['discount_type']==='PERCENT'?$promo['discount_value'].'%':rupiah($promo['discount_value']))?></td><td><?=number_format((int)$promo['used_count'])?> / <?=number_format((int)$promo['quota'])?></td><td><?=status_badge($active?'AVAILABLE':'EXPIRED')?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</div>

<div class="sec-h"><h2>Pemesanan terbaru</h2><a href="admin_reports.php">Lihat laporan <?=icon_svg('chev','s')?></a></div>
<section class="card"><div class="table-wrap"><table class="t"><thead><tr><th>Kode booking</th><th>Pelanggan</th><th>Kereta / rute</th><th>Total</th><th>Status</th></tr></thead><tbody>
<?php foreach($latest as $item): ?><tr><td><b><?=e($item['booking_code'])?></b><small class="table-sub"><?=e(date('d M Y H:i',strtotime($item['created_at'])))?></small></td><td><?=e($item['name'])?></td><td><?=e($item['namaKai'])?><small class="table-sub"><?=e($item['asal'])?> → <?=e($item['tujuan'])?></small></td><td><b><?=rupiah($item['total'])?></b></td><td><?=status_badge($item['status'])?></td></tr><?php endforeach; ?>
<?php if(!$latest): ?><tr><td colspan="5" class="muted">Belum ada data pemesanan.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php layout_end(); ?>
