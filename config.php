<?php
// Konfigurasi lokal XAMPP. Sesuaikan port MySQL bila instalasi memakai 3307.
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tiket_kereta_terstruktur');
define('DB_PORT', 3306);
date_default_timezone_set('Asia/Jakarta');
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true, 'secure'=>!empty($_SERVER['HTTPS']), 'samesite'=>'Lax']);
    session_start();
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $db->set_charset('utf8mb4');
} catch (Throwable $e) {
    http_response_code(503);
    exit('Database belum tersambung. Periksa config.php dan pastikan database tiket_kereta sudah diimpor.');
}
require_once __DIR__.'/helpers.php';
