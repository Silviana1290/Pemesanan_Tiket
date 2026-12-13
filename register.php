<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
        flash('error', 'Lengkapi data dengan benar. Kata sandi minimal 8 karakter.');
        go('register.php');
    }
    $q = $db->prepare('SELECT id FROM customer_users WHERE email=?');
    $q->bind_param('s', $email);
    $q->execute();
    if ($q->get_result()->num_rows) {
        flash('error', 'Email sudah terdaftar. Silakan masuk menggunakan akun tersebut.');
        go('register.php');
    }
    $username = preg_replace('/[^a-z0-9]/', '', strtolower(str_replace(' ', '', $name))).random_int(10, 99);
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $q = $db->prepare('INSERT INTO customer_users(name,username,email,password,no_hp,deposit) VALUES(?,?,?,?,?,0)');
    $q->bind_param('sssss', $name, $username, $email, $hash, $phone);
    $q->execute();
    flash('success', 'Akun berhasil dibuat. Silakan masuk untuk mulai memesan tiket.');
    go('login.php');
}
layout_start('Daftar', '', false);
?>
<div class="auth">
  <section class="auth-art">
    <a class="auth-brand" href="index.php"><span class="brand-mark" style="background:var(--gold);color:var(--navy)"><?=icon_svg('train','l')?></span><span style="color:#fff">Tiket<b style="color:var(--gold)">Kereta</b></span></a>
    <div><h1>Perjalanan<br>dimulai dari <span>sini.</span></h1><p style="margin-top:18px;color:#b9c9e8;max-width:390px">Buat akun pelanggan untuk mencari jadwal, memilih kursi, dan menyimpan tiket elektronik kamu.</p></div>
    <svg class="rails" viewBox="0 0 800 300" preserveAspectRatio="none" aria-hidden="true"><g stroke="#fff" stroke-width="3" fill="none"><path d="M-20 300 L330 90 M820 300 L470 90"/><path d="M80 300 L360 90M720 300 L440 90" opacity=".6"/></g><g stroke="#ffc02e" stroke-width="5"><path d="M250 220H550" opacity=".5"/><path d="M285 250H515" opacity=".65"/><path d="M320 280H480" opacity=".8"/></g></svg>
  </section>
  <section class="auth-form">
    <div class="auth-box">
      <h2>Buat akun baru</h2><p class="muted">Daftar sebagai pelanggan untuk mulai merencanakan perjalanan.</p>
      <form method="post" class="form-stack" data-loading-form>
        <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
        <div class="field"><label for="reg-name">Nama lengkap</label><div class="input"><?=icon_svg('user','s')?><input id="reg-name" name="name" placeholder="Nama sesuai identitas" autocomplete="name" required minlength="3"></div></div>
        <div class="field"><label for="reg-email">Email</label><div class="input"><?=icon_svg('mail','s')?><input id="reg-email" type="email" name="email" placeholder="nama@email.com" autocomplete="email" required></div></div>
        <div class="field"><label for="reg-phone">Nomor HP</label><div class="input"><?=icon_svg('user','s')?><input id="reg-phone" name="phone" placeholder="08xxxxxxxxxx" inputmode="tel" autocomplete="tel"></div></div>
        <div class="field"><label for="reg-password">Kata sandi</label><div class="input"><?=icon_svg('lock','s')?><input id="reg-password" type="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required><button class="iconbtn" type="button" data-toggle-password="#reg-password" aria-label="Tampilkan kata sandi" style="width:34px;height:34px;border:0;background:transparent"><?=icon_svg('eye','s')?></button></div><span class="hint">Gunakan minimal 8 karakter.</span></div>
        <button class="btn btn-gold lg block" type="submit"><span class="spin"></span><span class="lbl">Daftar akun</span></button>
      </form>
      <div class="auth-links"><span>Sudah punya akun?</span><a href="login.php">Masuk di sini</a></div>
    </div>
  </section>
</div>
<?php layout_end(); ?>
