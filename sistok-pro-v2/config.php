<?php
/**
 * SiStok Pro v2 — Konfigurasi Utama
 */

define('DB_HOST',    'localhost');
define('DB_NAME',    'SISTOK-PRO-V2');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME',    'SiStok Pro');
define('APP_VERSION', '2.0.0');
define('APP_TAGLINE', 'Integrated Inventory & Logistics System');
// BASE_URL untuk InfinityFree/hosting agar link aset & redirect tidak mengarah ke localhost/root yang salah.
// Pakai path relatif dari script: aman untuk kasus root domain maupun subfolder.
// Contoh output: '' atau '/sistok-pro-v2'
define('BASE_URL', rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/')); 
if (BASE_URL === '.' ) { define('BASE_URL',''); }
define('ROOT_PATH',   __DIR__);

define('STOK_MINIMUM', 10);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_name('SISTOK_V2');
    session_set_cookie_params(['lifetime'=>7200,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

spl_autoload_register(function($c) {
    $f = ROOT_PATH . '/classes/' . $c . '.php';
    if (file_exists($f)) require_once $f;
});
