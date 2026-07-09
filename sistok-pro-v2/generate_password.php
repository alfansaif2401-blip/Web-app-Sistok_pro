<?php
/**
 * generate_password.php
 * 
 * Tujuan:
 * - Mengganti placeholder password di tabel `users` dengan hash bcrypt yang valid
 * - Password dummy mengikuti catatan di database.sql:
 *   superadmin / admin123
 *   staff1     / staff123
 *   manager1   / manager123
 */

require_once __DIR__.'/config.php';
require_once ROOT_PATH.'/classes/Database.php';

// Hanya izinkan akses manual untuk mencegah abuse.
// Kamu bisa ubah kriteria proteksinya sesuai kebutuhan.
if (PHP_SAPI !== 'cli') {
    $allowed = isset($_GET['key']) && $_GET['key'] === 'sistok_admin';
    if (!$allowed) {
        http_response_code(403);
        echo '<!doctype html><html><body style="font-family:sans-serif;background:#fff0f0;padding:40px">'
           . '<h2>403 Forbidden</h2>'
           . '<p>Access denied. Panggil: <code>?key=sistok_admin</code></p>'
           . '</body></html>';
        exit;
    }
}

$db = Database::getInstance();

$map = [
    'superadmin' => 'admin123',
    'staff1'     => 'staff123',
    'staff2'     => 'staff123', // opsional jika kamu ingin pakai pola sama
    'manager1'   => 'manager123',
    'manager2'   => 'manager123', // opsional
];

$updated = 0;
$skipped = 0;

foreach ($map as $username => $plainPassword) {
    $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

    // Pastikan user ada
    try {
        $user = $db->fetchOne('SELECT id FROM users WHERE username=? LIMIT 1', [$username]);
        if (!$user) {
            $skipped++;
            continue;
        }

        $db->execute('UPDATE users SET password=? WHERE id=?', [$hash, (int)$user['id']]);
        $updated++;
    } catch (Throwable $e) {
        // Jika tabel users tidak ada di DB yang sedang dipakai.
        // Stop dan tampilkan penyebab.
        http_response_code(500);
        echo '<!doctype html><html><body style="font-family:sans-serif;background:#fff0f0;padding:40px">'
            . '<h2>Gagal generate password</h2>'
            . '<p>Kesalahan query: '.htmlspecialchars($e->getMessage()).'</p>'
            . '<p>Pastikan import database.sql sudah benar dan DB_NAME di config.php sesuai.</p>'
            . '</body></html>';
        exit;
    }
}

// Redirect / output
$msg = sprintf('Selesai. Updated=%d, Skipped(not found)=%d', $updated, $skipped);

if (PHP_SAPI !== 'cli') {
    echo '<!doctype html><html><body style="font-family:sans-serif;background:#f8fafc;padding:40px">'
        . '<h2>Generate Password Hash — OK</h2>'
        . '<p>'.$msg.'</p>'
        . '<p>Silakan login lagi di <a href="'.BASE_URL.'/login.php">login.php</a></p>'
        . '</body></html>';
    exit;
}

echo $msg.PHP_EOL;

