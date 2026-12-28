<?php
/** The new CMS is available by existing feature permissions; legacy PHP is Tech-only. */
final class CmsAccess
{
    public static function newRoutes(): array
    {
        return ['index.php','reset.php','2fa.php','login-link.php','logout.php','dashboard.php','image-upload.php',
            'simple-pages.php','simple-page.php','simple-section.php','simple-blogs.php','simple-blog.php',
            'simple-mixes.php','simple-mix.php','simple-announcements.php','simple-menu.php','simple-settings.php',
            'simple-design.php','simple-archive.php','simple-admin.php','simple-ai-prompts.php'];
    }
    public static function isTech(?array $account): bool
    {
        return $account && empty($account['archived']) && ($account['userrole'] ?? '')==='Tech';
    }
    public static function isAdmin(?array $account): bool
    {
        return $account && empty($account['archived']) && in_array($account['userrole'] ?? '', ['Admin','Tech'], true);
    }
    public static function features(): array
    {
        return ['pages'=>'Pages','blogs'=>'Blogs','announcements'=>'Announcements','mixes'=>'Mixes','menu'=>'Menu','design'=>'Global Design','settings'=>'Settings','ai_prompts'=>'AI Prompts','ai_prompts_manage'=>'Admin: Manage AI Prompts','users'=>'Admin: Users','permissions'=>'Admin: Menu access'];
    }
    public static function allowed(PDO $db, ?array $account, string $feature): bool
    {
        if (!$account || !empty($account['archived'])) return false;
        if (in_array($feature,['admin','users','permissions','ai_prompts_manage'],true) && !self::isAdmin($account)) return false;
        if (self::isTech($account) || $feature==='admin') return true;
        $value=DB::run($db,'SELECT allowed FROM cms_dashboard_access WHERE role_name=? AND feature=?',[$account['userrole'],$feature])->fetchColumn();
        if ($value!==false) return (bool)$value;
        // Unconfigured settings tools retain the original preferences permission.
        if (in_array($feature,['menu','design','settings'],true)) {
            return (bool)DB::run($db,"SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole required_role ON required_role.name=m.userrole JOIN cms_userrole account_role ON account_role.name=? WHERE m.form=2 AND m.url='recordPreferences.php' AND m.showonweb='Yes' AND required_role.level<=account_role.level LIMIT 1",[$account['userrole']])->fetchColumn();
        }
        return true;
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
