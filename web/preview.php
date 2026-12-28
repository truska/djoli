<?php
/** Private, saved-content previews. An editor session is required for every request. */
ob_start();
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/CmsPreview.php';
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('Vary: Cookie', false);
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: SAMEORIGIN');
$type=is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$id=filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 0;
try {
    $preview=CmsPreview::open($conn, is_string($_SESSION['useremail'] ?? null) ? $_SESSION['useremail'] : null, $type, $id);
} catch (RuntimeException $exception) {
    http_response_code(403);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Private preview</title><h1>Private preview</h1><p>Sign in to the CMS with permission to edit this content, then open Preview from the editor.</p><p><a href="/wccms/index.php">CMS sign in</a></p></html>';
    exit;
}
if (!$preview) { http_response_code(404); echo 'Preview not found.'; exit; }
// Only a validated target supplies a public route; URL parameters cannot select templates.
$_GET=['url'=>$preview['route']];
chdir(__DIR__);
require __DIR__.'/inside.php';
