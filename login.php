<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $role = ($_POST['role'] ?? 'customer') === 'admin' ? 'admin' : 'customer';
    $attemptKey = $role.'|'.$email;
    $attempt = $_SESSION['login_attempts'][$attemptKey] ?? ['count'=>0, 'first'=>time()];
    if (time() - $attempt['first'] > 900) $attempt = ['count'=>0, 'first'=>time()];
    if ($attempt['count'] >= 5) {
        flash('error', 'Terlalu banyak percobaan masuk. Silakan coba kembali setelah 15 menit.');
        go('login.php?role='.$role);
    }

    $table = $role === 'admin' ? 'admin' : 'customer_users';
    $stmt = $db->prepare("SELECT * FROM `$table` WHERE email=? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $valid = false;
    if ($row) {
        $stored = (string)$row['password'];
        $valid = password_verify($pass, $stored);
        // Compatibility for accounts created by the earlier plaintext-password project.
        if (!$valid && $stored !== '' && hash_equals($stored, $pass)) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $update = $db->prepare("UPDATE `$table` SET password=? WHERE id=?");
            $update->bind_param('si', $hash, $row['id']);
            $update->execute();
            $valid = true;
        }
    }

    if ($valid) {
        unset($_SESSION['login_attempts'][$attemptKey]);
        session_regenerate_id(true);
        $_SESSION['email'] = $row['email'];
        $_SESSION['auth_user'] = [
            'id' => (int)$row['id'],
            'name' => $role === 'admin' ? ($row['username'] ?? 'Admin') : ($row['name'] ?? $row['username']),
            'email' => $row['email'],
            'role' => $role,
        ];
        go($role === 'admin' ? 'admin.php' : 'index.php');
    }

    $attempt['count']++;
    $_SESSION['login_attempts'][$attemptKey] = $attempt;
    flash('error', 'Email atau kata sandi tidak sesuai. Periksa kembali data masuk Anda.');
    go('login.php?role='.$role);
}

$role = ($_GET['role'] ?? '') === 'admin' ? 'admin' : 'customer';
layout_start('Masuk', '', false);
?>
<div class="auth">
  <section class="auth-art">
    <a class="auth-brand" href="index.php"><span class="brand-mark" style="background:var(--gold);color:var(--navy)"><?=icon_svg('train','l')?></span><span style="color:#fff">Tiket<b style="color:var(--gold)">Kereta</b></span></a>
    <div>
      <h1>Satu tiket,<br>sampai <span>tujuan.</span></h1>
      <p style="margin-top:18px;color:#b9c9e8;max-width:390px">Pesan tiket, pilih kursi, dan kelola perjalanan dalam satu tempat. Mulai perjalananmu dengan lebih mudah.</p>
    </div>
    <svg class="rails" viewBox="0 0 800 300" preserveAspectRatio="none" aria-hidden="true"><g stroke="#fff" stroke-width="3" fill="none"><path d="M-20 300 L330 90 M820 300 L470 90"/><path d="M80 300 L360 90M720 300 L440 90" opacity=".6"/></g><g stroke="#ffc02e" stroke-width="5"><?php foreach([120,150,185,225,275] as $i=>$y): ?><path d="M<?=400-($y-80)*1.1?> <?=$y?> H<?=400+($y-80)*1.1?>" opacity="<?=.3+$i*.14?>"/><?php endforeach; ?></g></svg>
  </section>
  <section class="auth-form">
    <div class="auth-box">
      <h2>Selamat datang kembali</h2>
      <p class="muted">Masuk untuk melihat tiket, jadwal, dan saldo perjalanan kamu.</p>
      <form method="post" class="form-stack" data-loading-form>
        <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
        <input type="hidden" name="role" value="<?=e($role)?>">
        <div class="seg" data-role-switch aria-label="Pilih jenis akun">
          <button type="button" data-role-choice="customer" class="<?=$role==='customer'?'on':''?>" aria-pressed="<?=$role==='customer'?'true':'false'?>">Pelanggan</button>
          <button type="button" data-role-choice="admin" class="<?=$role==='admin'?'on':''?>" aria-pressed="<?=$role==='admin'?'true':'false'?>">Admin</button>
        </div>
        <div class="field"><label for="login-email">Email</label><div class="input"><?=icon_svg('mail','s')?><input id="login-email" type="email" name="email" placeholder="nama@email.com" autocomplete="username" required></div></div>
        <div class="field"><label for="login-password">Kata sandi</label><div class="input"><?=icon_svg('lock','s')?><input id="login-password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required><button class="iconbtn" type="button" data-toggle-password="#login-password" aria-label="Tampilkan kata sandi" style="width:34px;height:34px;border:0;background:transparent"><?=icon_svg('eye','s')?></button></div></div>
        <button class="btn btn-primary lg block" type="submit"><span class="spin"></span><span class="lbl">Masuk ke akun</span></button>
      </form>
      <div class="auth-links"><span>Belum punya akun?</span><a href="register.php">Daftar gratis</a></div>
    </div>
  </section>
</div>
<?php layout_end(); ?>
