<?php
// CMS page layout: the editable story items begin directly below the site header.
$storyPageLayoutActive=true;
$storyPageBase=rtrim((string)($baseURL ?? ''),'/');
?>
<link rel="stylesheet" href="<?= htmlspecialchars($storyPageBase,ENT_QUOTES,'UTF-8') ?>/css/story-home.css?v=<?= filemtime(__DIR__.'/../css/story-home.css') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars($storyPageBase,ENT_QUOTES,'UTF-8') ?>/css/blog-detail.css?v=<?= filemtime(__DIR__.'/../css/blog-detail.css') ?>">
<div class="story-home">
    <h1 class="visually-hidden"><?= htmlspecialchars($rowpage['name'],ENT_QUOTES,'UTF-8') ?></h1>
    <?php include __DIR__.'/page-content.php'; ?>
</div>
