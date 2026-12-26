<?php if(function_exists('cmsArchiveButton')): ?>
<dialog id="cms-archive-dialog" aria-labelledby="cms-archive-title" aria-describedby="cms-archive-description">
<h2 id="cms-archive-title">Archive this item?</h2>
<p id="cms-archive-description">This will unpublish <strong id="cms-archive-name">this item</strong> and remove it from the admin lists. Its content and files will be kept.</p>
<div class="cms-archive-dialog-actions"><button type="button" id="cms-archive-cancel" autofocus>Cancel</button><button type="button" id="cms-archive-confirm">Archive</button></div>
</dialog>
<link rel="stylesheet" href="css/simple-archive.css?v=<?= filemtime(__DIR__.'/../css/simple-archive.css') ?>">
<script src="js/simple-archive.js?v=<?= filemtime(__DIR__.'/../js/simple-archive.js') ?>" defer></script>
<?php endif; ?>
