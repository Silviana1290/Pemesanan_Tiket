<?php
require 'config.php';
$me = require_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $amount = (float)($_POST['amount'] ?? 0);
    if ($amount < 10000 || $amount > 10000000 || floor($amount) != $amount) {
        flash('error', 'Nominal top up harus berupa bilangan rupiah antara Rp10.000 dan Rp10.000.000.');
        go('wallet.php');
    }
    $reference = 'TOP'.strtoupper(bin2hex(random_bytes(5)));
    $q = $db->prepare("INSERT INTO wallet_transactions(customer_id,type,amount,status,reference_code,note) VALUES(?,'TOPUP',?,'PENDING',?,'Permintaan top up menunggu verifikasi admin')");
    $q->bind_param('ids', $me['id'], $amount, $reference);
    $q->execute();
    flash('success', 'Permintaan top up dikirim. Saldo akan bertambah setelah disetujui admin.');
    go('wallet.php');
}
$q = $db->prepare('SELECT deposit FROM customer_users WHERE id=?');
$q->bind_param('i', $me['id']); $q->execute();
$balance = (float)$q->get_result()->fetch_assoc()['deposit'];
$historyQuery = $db->prepare('SELECT * FROM wallet_transactions WHERE customer_id=? ORDER BY id DESC LIMIT 20');
$historyQuery->bind_param('i', $me['id']); $historyQuery->execute();
$history = $historyQuery->get_result()->fetch_all(MYSQLI_ASSOC);
layout_start('Dompet', 'wallet');
?>
<div class="page-head"><div><div class="page-kicker">Dompet digital</div><h1>Saldo & transaksi</h1><p>Pantau saldo dan ajukan pengisian dompet perjalanan.</p></div></div>
<div class="wallet-layout">
  <div>
    <section class="wcard">
      <small>Saldo tersedia</small>
      <div class="bal"><?=rupiah($balance)?></div>
      <div class="row between" style="position:relative;z-index:1"><span style="font-weight:700">TiketKereta Wallet</span><?=icon_svg('wallet','l')?></div>
      <small style="display:block;margin-top:10px">Saldo hanya bertambah setelah permintaan top up disetujui admin.</small>
    </section>
    <section class="card" style="margin-top:16px">
      <div class="booking-section-title"><h2>Isi saldo dompet</h2><?=icon_svg('plus','l')?></div>
      <p class="muted" style="font-size:13px">Pilih nominal cepat atau masukkan jumlah sendiri.</p>
      <div class="quick-amounts">
        <?php foreach([50000,100000,150000,200000,500000,1000000] as $amount): ?><button class="quick-amount" type="button" data-quick-amount="<?=$amount?>"><?=e(rupiah($amount))?></button><?php endforeach; ?>
      </div>
      <form method="post" class="form-stack" data-loading-form>
        <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
        <div class="field"><label for="amount-input">Nominal lainnya (Rp)</label><div class="input"><?=icon_svg('cash','s')?><input id="amount-input" type="number" name="amount" min="10000" max="10000000" step="1000" placeholder="Minimal 10.000" required></div><span class="hint">Minimal Rp10.000 · Maksimal Rp10.000.000.</span></div>
        <button class="btn btn-gold lg block" type="submit"><span class="spin"></span><span class="lbl">Ajukan top up</span></button>
      </form>
    </section>
  </div>
  <section class="card">
    <div class="booking-section-title"><h2>Riwayat transaksi</h2><?=icon_svg('clock','l')?></div>
    <?php if(!$history): ?><div class="no-data">Belum ada transaksi dompet.</div><?php else: foreach($history as $item):
      $isIn = in_array($item['type'],['TOPUP','REFUND','ADJUSTMENT'],true);
      $sign = $isIn ? '+' : '−';
      $icon = $item['type']==='TOPUP'?'plus':($item['type']==='PAYMENT'?'ticket':($item['type']==='REFUND'?'arrow':'cash'));
    ?>
      <article class="tx-row">
        <div class="tx-icon" style="<?=$isIn?'background:var(--ok-soft);color:var(--ok)':'background:var(--bad-soft);color:var(--bad)'?>"><?=icon_svg($icon)?></div>
        <div class="tx-main"><b><?=e(match($item['type']){'TOPUP'=>'Top up saldo','PAYMENT'=>'Pembayaran tiket','REFUND'=>'Pengembalian dana','ADJUSTMENT'=>'Penyesuaian saldo',default=>$item['type']})?></b><small><?=e($item['reference_code'])?> · <?=e(date('d M Y, H:i',strtotime($item['created_at'])))?></small><small><?=e($item['note']??'')?></small></div>
        <div class="tx-amount" style="color:<?=$item['status']==='REJECTED'?'var(--bad)':($item['status']==='PENDING'?'var(--gold-deep)':($isIn?'var(--ok)':'var(--bad)'))?>"><?=$sign?> <?=rupiah($item['amount'])?><small><?=e(match($item['status']){'SUCCESS'=>'Berhasil','PENDING'=>'Menunggu','REJECTED'=>'Ditolak',default=>$item['status']})?></small></div>
      </article>
    <?php endforeach; endif; ?>
  </section>
</div>
<?php layout_end(); ?>
