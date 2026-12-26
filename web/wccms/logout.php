<?php
// Logout must work even if the database or the regular CMS loader is unavailable.
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$username = $_SESSION['useremail'] ?? null;

try {
    require_once __DIR__ . '/../../private/db.php';
    require_once __DIR__ . '/../../private/CmsRememberLogin.php';
    CmsRememberLogin::forget();
} catch (Throwable $error) {
    error_log('CMS logout could not revoke its remembered-login token.');
}
// Clear the browser cookie even when database revocation was unavailable.
setcookie('__Secure-cms_remember', '', [
    'expires' => time() - 3600, 'path' => '/wccms/',
    'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
]);
unset($_COOKIE['__Secure-cms_remember']);

// Destroy the identity before optional logging can load any other application code.
$_SESSION = [];
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}
$options = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600, 'path' => $options['path'],
    'domain' => $options['domain'], 'secure' => $options['secure'],
    'httponly' => true, 'samesite' => 'Lax',
]);

if ($username !== null) {
    try {
        DB::query('INSERT INTO cms_log
            (username, datetime, result, contentid, action, `query`, notes, ip, browser, agent, form)
            VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $username, 'SUCCESS', 0, 'LogOut', 'N/A', 'User logged out',
                $_SERVER['REMOTE_ADDR'] ?? '', '', $_SERVER['HTTP_USER_AGENT'] ?? '', 'cms_adminlogin',
            ]);
    } catch (Throwable $error) {
        error_log('CMS logout audit could not be saved.');
    }
}
// Discard incidental output from legacy includes and always use an HTTP redirect.
ob_end_clean();
header('Location: /wccms/index.php', true, 303);
exit;
