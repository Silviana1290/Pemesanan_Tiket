<?php
require 'config.php';
require_admin();
$search=trim($_GET['q']??'');
if($search!==''){
  $like='%'.$search.'%';$q=$db->prepare('SELECT id,name,email,no_hp,deposit,created_at FROM customer_users WHERE name LIKE ? OR email LIKE ? ORDER BY id DESC');$q->bind_param('ss',$like,$like);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);
}else{
  $rows=$db->query('SELECT id,name,email,no_hp,deposit,created_at FROM customer_users ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
}
layout_start('Data pelanggan','customers');
?>
<div class="admin-page-head"><div><div class="page-kicker">Manajemen pengguna</div><h1>Data pelanggan</h1><p>Daftar akun pelanggan yang terdaftar di TiketKereta.</p></div><span class="badge b-info"><?=number_format(count($rows))?> data ditampilkan</span></div>
<form method="get" class="admin-panel report-filter" style="margin-bottom:18px"><div class="field" style="min-width:220px"><label for="customer-search">Cari nama atau email</label><input id="customer-search" name="q" value="<?=e($search)?>" placeholder="Ketik nama atau email"></div><button class="btn btn-primary"><?=icon_svg('search','s')?>Cari pelanggan</button><?php if($search!==''): ?><a class="btn btn-ghost" href="admin_customers.php">Reset</a><?php endif; ?></form>
<section class="card"><div class="table-wrap"><table class="t"><thead><tr><th>ID</th><th>Nama pelanggan</th><th>Email</th><th>Nomor HP</th><th>Saldo</th><th>Terdaftar</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><td>#<?=number_format($row['id'])?></td><td><strong><?=e($row['name'])?></strong></td><td><?=e($row['email'])?></td><td><?=e($row['no_hp']?:'—')?></td><td><strong><?=rupiah($row['deposit'])?></strong></td><td><?=e(date('d M Y',strtotime($row['created_at'])))?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="6" class="muted">Pelanggan tidak ditemukan.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php layout_end(); ?>
