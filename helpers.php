<?php
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go(string $url): never { header('Location: '.$url); exit; }
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_check(): void { if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['_csrf']??'', $_POST['_csrf']??'')) { http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman.'); } }
function flash(string $type, string $message): void { $_SESSION['_flash']=['type'=>$type,'message'=>$message]; }
function take_flash(): ?array { $f=$_SESSION['_flash']??null; unset($_SESSION['_flash']); return $f; }
function user(): ?array { return $_SESSION['auth_user']??null; }
function require_user(): array { if (!user() || (user()['role']??'')!=='customer') { flash('warning','Silakan masuk sebagai pelanggan.'); go('login.php'); } return user(); }
function require_admin(): array { if (!user() || (user()['role']??'')!=='admin') { flash('warning','Silakan masuk sebagai admin.'); go('login.php?role=admin'); } return user(); }
function rupiah($n): string { return 'Rp '.number_format((float)$n,0,',','.'); }
function icon_svg(string $name, string $size=''): string { return '<svg class="i '.e($size).'" aria-hidden="true"><use href="#'.e($name).'"></use></svg>'; }
function status_badge(string $status): string {
    $map=['PAID'=>['ok','Lunas'],'SUCCESS'=>['ok','Berhasil'],'PENDING'=>['wait','Menunggu'],'EXPIRED'=>['bad','Kedaluwarsa'],'CANCELLED'=>['bad','Dibatalkan'],'REJECTED'=>['bad','Ditolak'],'AVAILABLE'=>['ok','Tersedia']];
    [$kind,$label]=$map[$status]??['info',$status];
    return '<span class="badge b-'.$kind.'">'.e($label).'</span>';
}
function layout_start(string $title, string $active='', bool $navigation=true): void {
    global $db;
    $u=user(); $f=take_flash();
    $isAdmin=$navigation && $u && ($u['role']??'')==='admin';
    $mode=!$navigation?'auth':($isAdmin?'admin':'customer');
    $GLOBALS['tk_layout_mode']=$mode;
    $balance=0;
    if ($navigation && $u && ($u['role']??'')==='customer' && isset($db)) {
        try { $q=$db->prepare('SELECT deposit FROM customer_users WHERE id=?'); $q->bind_param('i',$u['id']); $q->execute(); $balance=(float)($q->get_result()->fetch_assoc()['deposit']??0); } catch(Throwable $ignored) {}
    }
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#14346B">
  <meta name="description" content="TiketKereta - cari jadwal, pilih kursi, dan kelola tiket perjalanan kereta.">
  <title><?=e($title)?> · TiketKereta</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
  <script defer src="assets/js/app.js"></script>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="train" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="14" rx="3.5"/><path d="M5 11h14M8.5 21l2-4M15.5 21l-2-4"/><circle cx="9" cy="14" r=".7"/><circle cx="15" cy="14" r=".7"/></symbol>
<symbol id="search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
<symbol id="swap" viewBox="0 0 24 24"><path d="M7 4 3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/></symbol>
<symbol id="cal" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3.5"/><path d="M3 10h18M8 3v4M16 3v4"/></symbol>
<symbol id="user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></symbol>
<symbol id="users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c2 .7 3.5 2.3 3.5 5.2"/></symbol>
<symbol id="wallet" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="14" rx="3.5"/><path d="M3 10h18M6 6l9-3 1.5 3"/><circle cx="16.5" cy="14.5" r="1.1"/></symbol>
<symbol id="ticket" viewBox="0 0 24 24"><path d="M3 9a2.5 2.5 0 0 0 0 6v3h18v-3a2.5 2.5 0 0 1 0-6V6H3z"/><path d="M14 6v2.5M14 11v2M14 15.5V18"/></symbol>
<symbol id="qr" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3M21 14v1M14 21h3M21 18v3"/></symbol>
<symbol id="clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
<symbol id="check" viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5"/></symbol>
<symbol id="x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
<symbol id="plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
<symbol id="bell" viewBox="0 0 24 24"><path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7M10 20a2 2 0 0 0 4 0"/></symbol>
<symbol id="home" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7v9H4zM10 20v-6h4v6"/></symbol>
<symbol id="seat" viewBox="0 0 24 24"><path d="M7 3.5h6a3 3 0 0 1 3 3V13H7zM5 13h14v4a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2zM8 19v2M16 19v2"/></symbol>
<symbol id="tag" viewBox="0 0 24 24"><path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.3"/></symbol>
<symbol id="shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/></symbol>
<symbol id="dl" viewBox="0 0 24 24"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></symbol>
<symbol id="chev" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
<symbol id="pin" viewBox="0 0 24 24"><path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></symbol>
<symbol id="lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
<symbol id="mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3.5"/><path d="m3 8 9 6 9-6"/></symbol>
<symbol id="filter" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4"/></symbol>
<symbol id="grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2"/></symbol>
<symbol id="chart" viewBox="0 0 24 24"><path d="M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3"/></symbol>
<symbol id="logout" viewBox="0 0 24 24"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/></symbol>
<symbol id="moon" viewBox="0 0 24 24"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></symbol>
<symbol id="sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M5 19l1.5-1.5M17.5 6.5 19 5"/></symbol>
<symbol id="spark" viewBox="0 0 24 24"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/></symbol>
<symbol id="cash" viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="12" rx="3"/><circle cx="12" cy="12" r="2.8"/><path d="M6 9v.01M18 15v.01"/></symbol>
<symbol id="eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
<symbol id="edit" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/></symbol>
</defs></svg>
<?php
    if ($mode==='auth') {
        echo '<main class="auth-page">';
        if ($f) { $kind=in_array($f['type'],['success','warning','error'],true)?$f['type']:'warning'; echo '<div class="auth-flash"><div class="flash flash-'.e($kind).'" role="status">'.e($f['message']).'</div></div>'; }
        return;
    }
    if ($mode==='admin') {
        $links=[
          'admin'=>['grid','Dashboard','admin.php'],
          'schedules'=>['cal','Jadwal','admin.php#form-jadwal'],
          'customers'=>['users','Pelanggan','admin_customers.php'],
          'reports'=>['chart','Laporan','admin_reports.php'],
        ];
        echo '<div class="adm"><aside class="side"><a class="brand" href="admin.php"><span class="brand-mark">'.icon_svg('train','l').'</span><span>Tiket<b>Kereta</b></span></a>';
        foreach($links as $key=>$item){echo '<a class="'.($active===$key?'on':''). '" href="'.e($item[2]).'">'.icon_svg($item[0],'s').e($item[1]).'</a>';}
        echo '<div class="sp"></div><a href="index.php">'.icon_svg('home','s').'Lihat aplikasi</a><a href="logout.php">'.icon_svg('logout','s').'Keluar</a></aside><main class="adm-main">';
    } else {
        $nav=[
          'home'=>['home','Beranda','index.php'],
          'results'=>['search','Cari','index.php#search-form'],
          'tickets'=>['ticket','Tiket saya','my_tickets.php'],
          'wallet'=>['wallet','Dompet','wallet.php'],
        ];
        echo '<div class="shell"><header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">'.icon_svg('train','l').'</span><span>Tiket<b>Kereta</b></span></a><nav class="nav">';
        foreach($nav as $key=>$item){echo '<a class="'.($active===$key?'on':''). '" href="'.e($item[2]).'">'.icon_svg($item[0],'s').e($item[1]).'</a>';}
        echo '</nav><div class="top-r">';
        if($u && ($u['role']??'')==='customer'){echo '<a class="chip-wallet" href="wallet.php">'.icon_svg('wallet','s').'<span class="t">'.rupiah($balance).'</span></a>';} else {echo '<a class="btn btn-primary sm" href="login.php">Masuk</a>';}
        echo '<button class="iconbtn hide-m" type="button" data-theme-toggle aria-label="Ganti mode warna">'.icon_svg('moon').'</button>';
        if($u){$initial=strtoupper(substr((string)($u['name']??'T'),0,1));echo '<a class="avatar" href="profile.php" aria-label="Profil">'.e($initial).'</a><a class="hide-m muted" href="logout.php" title="Keluar">'.icon_svg('logout','s').'</a>';} else {echo '<a class="btn btn-gold sm hide-m" href="register.php">Daftar</a>';}
        echo '</div></header><main class="wrap">';
    }
    if($f){$kind=in_array($f['type'],['success','warning','error'],true)?$f['type']:'warning';echo '<div class="flash flash-'.e($kind).'" role="status">'.icon_svg($kind==='success'?'check':($kind==='error'?'x':'bell'),'s').'<span>'.e($f['message']).'</span></div>';}
}
function layout_end(): void {
    $mode=$GLOBALS['tk_layout_mode']??'customer';
    if($mode==='admin'){
        echo '<footer class="footer"><span>© '.date('Y').' TiketKereta · Panel administrasi</span><span>Kelola perjalanan dengan lebih teratur.</span></footer></main></div>';
        echo '<nav class="admin-mobile-nav" aria-label="Navigasi admin">';
        $adminItems=[['admin','grid','Dashboard','admin.php'],['schedules','cal','Jadwal','admin.php#form-jadwal'],['customers','users','Pelanggan','admin_customers.php'],['reports','chart','Laporan','admin_reports.php']];
        $current=basename($_SERVER['PHP_SELF']??'admin.php');
        foreach($adminItems as $item){$on=($current===basename(parse_url($item[3], PHP_URL_PATH) ?: 'admin.php') && $item[0]!=='schedules');echo '<a class="'.($on?'on':'').'" href="'.e($item[3]).'">'.icon_svg($item[1]).e($item[2]).'</a>';}
        echo '</nav>';
    } elseif($mode==='customer'){
        echo '<footer class="footer"><span>© '.date('Y').' TiketKereta</span><span>Perjalanan nyaman dimulai di sini.</span></footer></main></div>';
        echo '<nav class="tabbar" aria-label="Navigasi utama">';
        $items=[['home','home','Beranda','index.php'],['search','search','Cari','index.php#search-form'],['tickets','ticket','Tiket','my_tickets.php'],['wallet','wallet','Dompet','wallet.php'],['profile','user','Profil','profile.php']];
        $path=basename($_SERVER['PHP_SELF']??'index.php');
        foreach($items as $item){$on=($path==='index.php'&&$item[0]==='home')||($path==='search.php'&&$item[0]==='search')||($path===$item[0].'.php');echo '<a class="'.($on?'on':'').'" href="'.e($item[3]).'">'.icon_svg($item[1]).e($item[2]).'</a>';}
        echo '</nav>';
    } else { echo '</main>'; }
    echo '</body></html>';
}
