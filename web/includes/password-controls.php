<?php
// Shared by public/CMS layouts and the standalone sign-in/password-reset pages.
if (!defined('SITE_PASSWORD_CONTROLS_INCLUDED')):
    define('SITE_PASSWORD_CONTROLS_INCLUDED', true);
?>
<link rel="stylesheet" href="/css/password-controls.css?v=<?= filemtime(__DIR__ . '/../css/password-controls.css') ?>">
<script src="/js/password-controls.js?v=<?= filemtime(__DIR__ . '/../js/password-controls.js') ?>" defer></script>
<?php endif; ?>
