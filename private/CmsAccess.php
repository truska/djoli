<?php
/** The new CMS is available by existing feature permissions; legacy PHP is Tech-only. */
final class CmsAccess
{
    public static function newRoutes(): array
    {
        return ['index.php','reset.php','2fa.php','login-link.php','logout.php','dashboard.php','image-upload.php',
            'simple-pages.php','simple-page.php','simple-section.php','simple-blogs.php','simple-blog.php',
            'simple-mixes.php','simple-mix.php','simple-announcements.php','simple-menu.php','simple-settings.php',
            'simple-design.php','simple-archive.php'];
    }
    public static function isTech(?array $account): bool
    {
        return $account && empty($account['archived']) && ($account['userrole'] ?? '')==='Tech';
    }
    public static function requiresTech(string $script): bool
    {
        if(!str_starts_with($script,'/wccms/'))return false;
        return !in_array(substr($script,strlen('/wccms/')),self::newRoutes(),true);
    }
    public static function enforce(PDO $db, string $script): void
    {
        if(!self::requiresTech($script))return;
        $email=$_SESSION['useremail'] ?? null;
        $account=is_string($email)?DB::run($db,'SELECT userrole,archived FROM cms_adminlogin WHERE username=?',[$email])->fetch(PDO::FETCH_ASSOC):false;
        if(self::isTech($account ?: null))return;
        if(!$account || !empty($account['archived']))unset($_SESSION['useremail'],$_SESSION['user']);
        $destination=isset($_SESSION['useremail'])?'/wccms/dashboard.php':'/wccms/index.php';
        if(in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',['GET','HEAD'],true) && !headers_sent()){
            header('Location: '.$destination,true,303);exit;
        }
        http_response_code(403);
        if(($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')==='XMLHttpRequest'){
            if(!headers_sent())header('Content-Type: application/json');
            echo json_encode(['error'=>'This screen is available to Tech users only. Use the new CMS dashboard.']);
        }else echo '<p>This screen is available to Tech users only. <a href="'.$destination.'">Open the new CMS</a>.</p>';
        exit;
    }
}
