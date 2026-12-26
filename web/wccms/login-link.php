<?php
ob_start();
require __DIR__ . '/../../private/bootstrap.php';
require_once __DIR__ . '/../../private/CmsLoginLink.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');

// Opening a link only stages it. A deliberate, CSRF-protected POST signs in,
// so email scanners/prefetchers cannot consume the one-time link on GET.
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    unset($_SESSION['cms_email_link_token'], $_SESSION['cms_email_link_csrf']);
    if (is_string($token) && preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
        $_SESSION['cms_email_link_token'] = $token;
        $_SESSION['cms_email_link_csrf'] = bin2hex(random_bytes(32));
    }
    header('Location: /wccms/login-link.php', true, 303);
    exit;
}
$message = '';
$signedIn = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['confirm_csrf'] ?? null;
    if (!is_string($csrf) || !isset($_SESSION['cms_email_link_csrf'])
        || !hash_equals($_SESSION['cms_email_link_csrf'], $csrf)) {
        $message = 'Please reopen the link in your email and try again.';
    } else {
        $token = $_SESSION['cms_email_link_token'] ?? '';
        unset($_SESSION['cms_email_link_token'], $_SESSION['cms_email_link_csrf']);
        $result = CmsLoginLink::consume($token);
        if (!$result) {
            $message = 'This link has expired or has already been used. Please request a new email sign-in link.';
        } else {
            $account = $result['user'];
            $prefs = DB::query('SELECT name,value FROM preferences')->fetchAll(PDO::FETCH_KEY_PAIR);
            if (($prefs['pref2fa'] ?? 'No') === 'Yes') {
                require_once __DIR__ . '/controllers/cmsUser.php';
                $email = DB::escape(DB::connection(), $account['username']);
                $cmsUser = new CMSUser($email);
                $code = random_int(100000, 999999);
                $saved = $cmsUser->save2fa($email, $code);
                $sent = ($saved['status'] ?? 0) == 200
                    ? $cmsUser->send2fa($prefs['prefManagerEmail'], $account['username'], $code) : [];
                if (($sent['status'] ?? 0) == 200) {
                    session_regenerate_id(true);
                    $_SESSION['cms_login_pending'] = [
                        'username' => $account['username'], 'remember' => $result['remember'], 'expires' => time() + 600,
                    ];
                    header('Location: /wccms/2fa.php?u=' . rawurlencode($account['username']), true, 303);
                    exit;
                }
                $message = 'The verification code could not be sent. Please sign in again.';
            } else {
                $rememberOk = CmsRememberLogin::completeLogin($account, $result['remember']);
                try {
                    DB::query('INSERT INTO cms_log (username,datetime,result,contentid,action,`query`,notes,ip,browser,agent,form)
                        VALUES (?,NOW(),?,?,?,?,?,?,?,?,?)', [
                            $account['username'], 'SUCCESS', $account['id'], 'Email LogIn', 'N/A', 'Signed in using one-time email link',
                            $_SERVER['REMOTE_ADDR'] ?? '', '', $_SERVER['HTTP_USER_AGENT'] ?? '', 'cms_adminlogin',
                        ]);
                } catch (Throwable $error) { error_log('CMS email sign-in audit could not be saved.'); }
                if ($rememberOk) {
                    header('Location: /wccms/dashboard.php', true, 303);
                    exit;
                }
                $signedIn = true;
                $message = 'You are signed in. Seven-day login could not be enabled on this browser.';
            }
        }
    }
}
$pending = isset($_SESSION['cms_email_link_token']);
if (!$pending && $message === '') $message = 'Open the sign-in link from your email, or request a new one.';
require_once __DIR__ . '/../../private/DevelopmentBanner.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Email sign-in</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/style-responsive.css">
    <link rel="stylesheet" href="css/auth.css?v=<?= filemtime(__DIR__ . '/css/auth.css') ?>">
    <?php renderDevelopmentBannerHead(); ?>
</head>
<body class="login-body cms-auth-page">
<?php renderDevelopmentBanner(); ?>
<main class="form-signin">
    <h2 class="form-signin-heading">Email sign-in</h2>
    <div class="login-wrap">
        <?php if ($message !== ''): ?><div class="auth-notice" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if ($pending): ?>
            <p class="auth-intro">Choose Continue to sign in securely. This link can only be used once.</p>
            <form method="post" action="/wccms/login-link.php">
                <input type="hidden" name="confirm_csrf" value="<?= htmlspecialchars($_SESSION['cms_email_link_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <button class="auth-primary-button" type="submit">Continue</button>
            </form>
        <?php elseif ($signedIn): ?>
            <a class="auth-primary-button" href="/wccms/dashboard.php">Continue to dashboard</a>
        <?php endif; ?>
        <div class="auth-secondary-actions"><a class="auth-secondary-button" href="/wccms/index.php">Back to sign in</a></div>
    </div>
</main>
</body>
</html>
