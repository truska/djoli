<?php
require __DIR__ . '/../../../private/bootstrap.php';
require_once (dirname(__FILE__) . '/../logrecord.php');
require_once (dirname(__FILE__) . '/../include/session.php');
require_once (dirname(__FILE__) . '/../include/functions.php');
require_once (dirname(__FILE__) . '/../controllers/cmsUser.php'); // User class (admin)
require_once (dirname(__FILE__) . '/../controllers/User.php'); // User class (front)
require_once (dirname(__FILE__) . '/../controllers/menu.php');
require_once (dirname(__FILE__) . '/../controllers/imageResizer.php');
//require_once (dirname(__FILE__) . '/../controllers/formField.php');
require_once (dirname(__FILE__) . '/../controllers/preferences.php');
require_once (dirname(__FILE__) . '/../controllers/recordView.php');
require_once (dirname(__FILE__) . '/../controllers/recordEdit.php');
require_once (dirname(__FILE__) . '/../controllers/recordAdd.php');

if($pageType == 'prefs') {
   require_once (dirname(__FILE__) . '/../controllers/formFieldPrefs.php');
}
else
{
   require_once (dirname(__FILE__) . '/../controllers/formField.php');
}

$prefs = loadPrefs($conn);
// $prefshop = loadShopPrefs();


// Check For SSL (as set in Prefs) and et up base URL for all internal links
require_once __DIR__ . '/../../includes/site-origin.php';
$baseURL = siteOrigin(($prefs['prefSSL'] ?? 'No') === 'Yes');

$BASE_URL = $baseURL;

// check if user is logged in
if (!isset($_SESSION["useremail"])) {
   if (
      $_SERVER['PHP_SELF'] !== '/wccms/index.php' &&
      $_SERVER['PHP_SELF'] !== '/wccms/reset.php' &&
      $_SERVER['PHP_SELF'] !== '/wccms/2fa.php'
   ) {
      header("Location: " . $BASE_URL . "/wccms/index.php");
      exit();
   }
} else {
   $USER = new CMSUser($_SESSION['useremail']);
   $user = $USER->getUser();
   if (!$user || !empty($user['archived'])) {
      CmsRememberLogin::forget();
      unset($_SESSION['useremail'], $_SESSION['user']);
      header('Location: /wccms/index.php', true, 303);
      exit;
   }
}

if (!isset($userid) && isset($_SESSION['userid'])) {
   $userid = $_SESSION['userid'];
}
if (isset($user)) {
   $route=basename($_SERVER['SCRIPT_NAME'] ?? '');
   $feature=match($route) {
      'simple-pages.php','simple-page.php','simple-section.php'=>'pages',
      'simple-blogs.php','simple-blog.php'=>'blogs',
      'simple-mixes.php','simple-mix.php'=>'mixes',
      'simple-announcements.php'=>'announcements',
      'simple-menu.php'=>'menu','simple-design.php'=>'design','simple-settings.php'=>'settings',
      'simple-ai-prompts.php'=>'ai_prompts',
      'simple-admin.php'=>'admin',default=>null
   };
   if ($feature && !CmsAccess::allowed($conn,$user,$feature)) { http_response_code(403); exit('You do not have permission to access this function.'); }
}
