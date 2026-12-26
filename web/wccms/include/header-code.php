<!-- START header-code -->

<title>wITeCanvas CMS - <?php echo $prefs["prefSiteName"]; ?></title>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="wITeCanvas CMS System">
<meta name="author" content="wITeCanvas">
<meta name="keyword" content="wITeCanvas, cms, truska, digita">
<link rel="shortcut icon" href="img/witecanvas-favicon.ico">
<meta name="robots" content="noindex, nofollow" />

<!-- ✅ jQuery CDN -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- ✅ Bootstrap CSS CDN -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Optional Reset / Slidebar / Wizard / Custom styles -->
<link href="css/bootstrap-reset.css" rel="stylesheet">
<link href="css/slidebars.css" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="css/jquery.steps.css" />
<link href="css/style.css?v=<?= filemtime(__DIR__.'/../css/style.css') ?>" rel="stylesheet">
<link href="css/style-responsive.css" rel="stylesheet">

<!-- ✅ Font Awesome 6.4 (CDN with token) -->
<script src="https://kit.fontawesome.com/<?php echo $prefs["prefFontAwsomeToken"]; ?>" crossorigin="anonymous"></script>

<!-- ✅ Dropzone -->
<!-- Obselet Code -->
<!--
<script src="https://rawgit.com/enyo/dropzone/master/dist/dropzone.js"></script>
<link rel="stylesheet" href="https://rawgit.com/enyo/dropzone/master/dist/dropzone.css">
-->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js"></script>

<!-- ✅ DataTables CSS (still used) -->
<link href="https://cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/buttons/1.5.2/css/buttons.bootstrap4.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/responsive/2.2.3/css/responsive.bootstrap4.min.css" rel="stylesheet">

<!-- Flatpickr Date picker for managed formating -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">

<!-- TinyMCE: self-hosted editor, plugins, skins and icons for every admin screen. -->
<?php if (empty($imageOnly)): ?><script src="/wccms/js/tinymce-6.8.6/tinymce.min.js"></script><?php endif; ?>

<!-- ✅ Optional dynamic CSS injection -->
<!--
<?php if ($customcss) echo "<style>{$customcss}</style>"; ?>
-->

<!-- ✅ Toast Notifications -->
<script src="/wccms/js/Toast.js"></script>

<!-- END header-code -->

<?php require_once __DIR__ . '/../../../private/DevelopmentBanner.php'; renderDevelopmentBannerHead(); ?>

<?php
$cmsScrollControls = !empty($simpleDashboard) || (int)($formnumber ?? 0) === 21;
if ($cmsScrollControls): ?>
<link rel="stylesheet" href="/css/scroll-controls.css?v=<?= filemtime(__DIR__.'/../../css/scroll-controls.css') ?>">
<link rel="stylesheet" href="css/eye-gaze-scroll.css?v=<?= filemtime(__DIR__.'/../css/eye-gaze-scroll.css') ?>">
<?php endif; ?>

<?php include __DIR__ . '/../../includes/password-controls.php'; ?>

<?php if (!CmsAccess::isTech($user ?? null)): ?>
<style>#main-content { margin-left:0 !important; }</style>
<?php endif; ?>
