<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/CmsAccess.php';
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
// Deliberately assign in the caller's scope, including standalone endpoints.
$conn = DB::connection();

// All CMS entry points, including upload endpoints, can restore a remembered login.
if (str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/wccms/')) {
    require_once __DIR__ . '/CmsRememberLogin.php';
    CmsRememberLogin::resume();
    CmsAccess::enforce($conn, $_SERVER['SCRIPT_NAME']);
}
