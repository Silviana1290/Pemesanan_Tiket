<?php
require 'config.php';
$me = user();
if (!$me) go('login.php');
$table = ($me['role'] ?? '') === 'admin' ? 'admin' : 'customer_users';
$q = $db->prepare("SELECT * FROM `$table` WHERE id=?");
$q->bind_param('i', $me['id']); $q->execute();
$row = $q->get_result()->fetch_assoc();
if (!$row) { unset($_SESSION['auth_user']); flash('warning','Sesi akun tidak ditemukan. Silakan masuk kembali.'); go('login.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    if (!password_verify($current, (string)$row['password'])) {
        flash('error','Kata sandi saat ini tidak benar.'); go('profile.php');
    }
    if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error','Nama minimal 3 karakter dan email harus valid.'); go('profile.php');
    }
    if ($new !== '' && strlen($new) < 8) {
        flash('error','Kata sandi baru minimal 8 karakter.'); go('profile.php');
    }
    $hash = $new !== '' ? password_hash($new, PASSWORD_DEFAULT) : $row['password'];
    try {
        if (($me['role'] ?? '') === 'admin') {
            $update = $db->prepare('UPDATE admin SET username=?,email=?,password=? WHERE id=?');
            $update->bind_param('sssi', $name, $email, $hash, $me['id']);
        } else {
            $update = $db->prepare('UPDATE customer_users SET name=?,email=?,no_hp=?,password=? WHERE id=?');
            $update->bind_param('ssssi', $name, $email, $phone, $hash, $me['id']);
        }
        $update->execute();
        $_SESSION['auth_user']['name'] = $name;
        $_SESSION['auth_user']['email'] = $email;
        $_SESSION['email'] = $email;
        flash('success','Profil berhasil diperbarui.'); go('profile.php');
    } catch (Throwable $error) {
        flash('error','Perubahan gagal disimpan. Pastikan alamat email belum digunakan akun lain.'); go('profile.php');
    }
}
$isAdmin = ($me['role'] ?? '') === 'admin';
$displayName = $isAdmin ? ($row['username'] ?? 'Admin') : ($row['name'] ?? 'Pelanggan');
$balance = 0;
if (!$isAdmin) $balance = (float)$row['deposit'];
layout_start('Profil','profile');
?>
<div class="page-head"><div><div class="page-kicker">Pengaturan akun</div><h1>Profil saya</h1><p>Perbarui informasi akun dan preferensi tampilan.</p></div></div>
<div class="profile-layout">
  <aside class="card profile-card">
    <div class="profile-avatar"><?=e(strtoupper(mb_substr($displayName,0,1)))?></div>
    <h2 style="font-size:18px"><?=e($displayName)?></h2>
    <p class="muted" style="font-size:13px"><?=e($row['email'])?></p>
    <span class="badge b-info" style="margin-top:12px"><?=$isAdmin?'Administrator':'Pelanggan'?></span>
    <div class="profile-shortcuts">
      <?php if(!$isAdmin): ?><a href="wallet.php"><?=icon_svg('wallet','s')?>Dompet · <?=rupiah($balance)?></a><a href="my_tickets.php"><?=icon_svg('ticket','s')?>Tiket saya</a><?php else: ?><a href="admin.php"><?=icon_svg('grid','s')?>Dashboard admin</a><?php endif; ?>
      <button class="btn btn-ghost block" type="button" data-theme-toggle><?=icon_svg('moon','s')?>Ganti mode gelap / terang</button>
      <a href="logout.php" style="color:var(--bad)"><?=icon_svg('logout','s')?>Keluar dari akun</a>
    </div>
  </aside>
  <section class="card">
    <div class="booking-section-title"><h2>Informasi akun</h2><?=icon_svg('user','l')?></div>
    <form method="post" class="form-stack" data-loading-form>
      <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
      <div class="field"><label for="profile-name"><?=$isAdmin?'Username admin':'Nama lengkap'?></label><input id="profile-name" name="name" value="<?=e($displayName)?>" autocomplete="name" required minlength="3"></div>
      <div class="field"><label for="profile-email">Email</label><input id="profile-email" type="email" name="email" value="<?=e($row['email'])?>" autocomplete="email" required></div>
      <?php if(!$isAdmin): ?><div class="field"><label for="profile-phone">Nomor HP</label><input id="profile-phone" name="phone" value="<?=e($row['no_hp']??'')?>" inputmode="tel" autocomplete="tel" placeholder="Nomor yang dapat dihubungi"></div><?php endif; ?>
      <div class="divider" style="border-top:1px dashed var(--line);margin:6px 0"></div>
      <h3 style="font-size:15px">Keamanan akun</h3>
      <div class="field"><label for="current-password">Kata sandi saat ini</label><input id="current-password" type="password" name="current_password" autocomplete="current-password" required></div>
      <div class="field"><label for="new-password">Kata sandi baru</label><input id="new-password" type="password" name="new_password" autocomplete="new-password" minlength="8" placeholder="Kosongkan jika tidak ingin mengubah"><span class="hint">Isi hanya ketika ingin mengganti kata sandi (minimal 8 karakter).</span></div>
      <button class="btn btn-gold lg" type="submit"><span class="spin"></span><span class="lbl">Simpan perubahan</span></button>
    </form>
  </section>
</div>
<?php layout_end(); ?>
