<!-- START header-code [DJO] -->

<meta charset="UTF-8">
<?php if (class_exists('CmsPreview', false) && CmsPreview::active()): ?>
<meta name="robots" content="noindex,nofollow,noarchive">
<link rel="stylesheet" href="/css/cms-preview.css?v=<?= filemtime(__DIR__.'/../css/cms-preview.css') ?>">
<?php endif; ?>
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">


<link rel="stylesheet" href="https://unpkg.com/swiper@14.4.0/swiper-bundle.min.css"/>

<!--Style Sheets -->
<link rel="stylesheet" href="<?php echo $baseURL ; ?>/css/style.css?v=<?= filemtime(__DIR__.'/../css/style.css') ?>">
<link rel="stylesheet" href="<?php echo $baseURL ; ?>/css/menu.css?v=<?= filemtime(__DIR__.'/../css/menu.css') ?>">
<link rel="stylesheet" href="<?php echo $baseURL ; ?>/css/responsive.css?v=<?= filemtime(__DIR__.'/../css/responsive.css') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/brand-motif.css?v=<?= filemtime(__DIR__.'/../css/brand-motif.css') ?>">


<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/scroll-controls.css?v=<?= filemtime(__DIR__.'/../css/scroll-controls.css') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/eye-gaze-scroll.css?v=<?= filemtime(__DIR__.'/../css/eye-gaze-scroll.css') ?>">

<!-- Shared accessibility defaults apply to every public page. -->
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/accessibility.css?v=<?= filemtime(__DIR__.'/../css/accessibility.css') ?>">

<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/cookiealert.css?v=<?= filemtime(__DIR__.'/../css/cookiealert.css') ?>">
<script src="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/js/cookiealert.js?v=<?= filemtime(__DIR__.'/../js/cookiealert.js') ?>" defer></script>

<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/footer.css?v=<?= filemtime(__DIR__.'/../css/footer.css') ?>">

<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/header.css?v=<?= filemtime(__DIR__.'/../css/header.css') ?>">

<!-- ICOs -->
<link rel="apple-touch-icon" sizes="180x180" href="<?php echo $baseURL ; ?>/filestore/images/icons/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="32x32" href="<?php echo $baseURL ; ?>/filestore/images/icons/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="<?php echo $baseURL ; ?>/filestore/images/icons/favicon-16x16.png">
<link rel="manifest" href="<?php echo $baseURL ; ?>/filestore/images/icons/site.webmanifest">

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;200;300;400;700&display=swap" rel="stylesheet">


<!-- Font Stuff -->
<script src="https://kit.fontawesome.com/<?php echo $prefs["prefFontAwsomeToken"];?>" crossorigin="anonymous"></script>

<!-- Graphic Tools -->
<link rel="stylesheet" type="text/css" href="<?php echo $baseURL ; ?>/css/magiczoomplus.css"/>
<script src="<?php echo $baseURL ; ?>/js/magiczoomplus.js" type="text/javascript"></script>

<!-- Other Tools -->
<?php

	if($prefs["prefHeaderCode"]) {
		echo withoutRetiredWidgets($prefs["prefHeaderCode"]);
	}


	//include("includes/include-contact-modal.php");
?>

<?php
// Retired page-header integrations stay disabled in PHP: nested HTML comments
// in stored header code previously leaked a visible closing comment marker.
$prefix = $prefs['prefPrefix'] ?? '';
require_once __DIR__ . '/../../private/DevelopmentBanner.php';
renderDevelopmentBannerHead();
?>

<!-- END header-code -->
<?php include __DIR__ . '/password-controls.php'; ?>

<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/css/page-background.css?v=<?= filemtime(__DIR__.'/../css/page-background.css') ?>">
