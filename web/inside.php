<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once(dirname(__FILE__) . '/setting/main-top-files.php');

if (isset($_SESSION['userid'])) {
   $userid = $_SESSION['userid'];
} else {
   $userid = 1;
}

$USER = new User($userid, $_SESSION['orderno'] ?? '');
?>

<!-- START INSIDE -->
<!DOCTYPE html>
<html lang="en">

<head>
   <!-- START Head -->
   <?php
   include("includes/controller.php");
   include("includes/header-code.php");
   include("includes/google.php");
   ?>
   <script src="<?php echo $baseURL ?>/js/Toast.js"></script>
   <!-- End Head -->
</head>

<body>
   <?php if (class_exists('CmsPreview', false) && CmsPreview::active()): ?>
   <aside class="cms-preview-notice" aria-label="Private preview"><strong>Private preview</strong> · Latest saved version. This preview is only available to authorised CMS editors. <a href="<?= htmlspecialchars($preview['editor'], ENT_QUOTES, 'UTF-8') ?>">Back to blog editor</a></aside>
   <?php endif; ?>
   <?php
   echo "<div class='pagetopbannerbg'>";

   include("includes/header.php");
   $backgroundImage = sitePickImage(siteBackgroundSettings($conn));
   $pageBackgroundStyle = '--site-page-background-image:none';
   if ($backgroundImage) {
      $pageBackgroundUrl = rtrim($baseURL, '/') . '/filestore/images/content/' . rawurlencode($backgroundImage['file']);
      $pageBackgroundStyle = '--site-page-background-image:url("' . $pageBackgroundUrl . '")';
   }
   echo '<div class="site-page-background" style="' . htmlspecialchars($pageBackgroundStyle, ENT_QUOTES, 'UTF-8') . '">';

   if ($pageLayout) {
      include("includes/" . $pageLayout . "");
   }

   echo "</div></div>";

   include("includes/footer.php");

   if ($_SERVER['REMOTE_ADDR'] == $prefs['prefTruskaIP']
      or $_SERVER['REMOTE_ADDR'] == $prefs['prefClientIP']
      or $_SERVER['REMOTE_ADDR'] == $prefs['prefClient1IP']
      or $_SERVER['REMOTE_ADDR'] == $prefs['prefCoderIP']
      or ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '') == $prefs['prefClientIP'] ) 
      {
         include("includes/footer-debug.php");
      }

   include("includes/cookiealert.php");

   include("includes/footer-code.php");
   ?>
</body>

</html>