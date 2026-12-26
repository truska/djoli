<?php
ob_start();
$pageType = '';
require __DIR__ . '/setting/main-top-files.php';
CmsRememberLogin::forget();
try {
    saveLogV2($_SESSION['useremail'], 'LogOut', 'N/A', 'cms_adminlogin', 'SUCCESS', 'User logged out', 0);
} catch (PDOException $error) {
    error_log('CMS logout audit could not be saved.');
}
$_SESSION = [];
session_destroy();
$options = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600, 'path' => $options['path'],
    'domain' => $options['domain'], 'secure' => $options['secure'],
    'httponly' => true, 'samesite' => 'Lax',
]);
header('Location: ' . $BASE_URL . '/wccms/index.php');
exit;
