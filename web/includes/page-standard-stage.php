<?php
// Render contained sections in runs, allowing full banners to reach browser edges.
require_once __DIR__.'/../../private/ContentSpacing.php';
$standardBase = rtrim((string)($baseURL ?? ''), '/');
$standardSections = DB::run($conn, "SELECT c.*, l.url AS section_layout_url FROM content c JOIN layout l ON l.id=c.layout WHERE c.page=? AND c.showonweb='Yes' AND c.archived=0 ORDER BY c.sort,c.id", [$rowpage['id']])->fetchAll();
$standardSectionOrdinal = 0;
$contentcount = 0;
$standardContainedOpen = false;
?>
<link rel="stylesheet" href="<?= htmlspecialchars($standardBase,ENT_QUOTES,'UTF-8') ?>/css/standard-stage.css?v=<?= filemtime(__DIR__.'/../css/standard-stage.css') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars($standardBase,ENT_QUOTES,'UTF-8') ?>/css/blog-detail.css?v=<?= filemtime(__DIR__.'/../css/blog-detail.css') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars($standardBase,ENT_QUOTES,'UTF-8') ?>/css/content-spacing.css?v=<?= filemtime(__DIR__.'/../css/content-spacing.css') ?>">
<div class="standard-stage-page">
    <h1 class="visually-hidden"><?= htmlspecialchars($rowpage['name'],ENT_QUOTES,'UTF-8') ?></h1>
    <?php foreach ($standardSections as $rowcontent):
        ++$contentcount;
        $standardFullWidth = $rowcontent['section_layout_url'] === 'content-banner-full.php';
        if (in_array($rowcontent['section_layout_url'], ['content-standard.php','content-standard-stage.php'], true)) ++$standardSectionOrdinal;
        $standardSectionFile = __DIR__.'/'.basename($rowcontent['section_layout_url']);
        if (!is_file($standardSectionFile)) continue;
        // Capture output first so an empty element adds no spacing or containers.
        ob_start(); include $standardSectionFile; $standardSectionHtml=ob_get_clean();
        if (trim($standardSectionHtml)==='') continue;
        if ($standardFullWidth && $standardContainedOpen) { echo '</div>'; $standardContainedOpen=false; }
        if (!$standardFullWidth && !$standardContainedOpen) { echo '<div class="container standard-stage-sections">'; $standardContainedOpen=true; }
        $standardSpacing=cmsContentSpacing($rowcontent);
        echo '<div class="cms-content-element'.($standardFullWidth?' cms-content-element--full':'').'" data-content-id="'.(int)$rowcontent['id'].'" style="--content-padding-top:'.$standardSpacing['top'].'px;--content-padding-bottom:'.$standardSpacing['bottom'].'px;">'.$standardSectionHtml.'</div>';
    endforeach;
    if ($standardContainedOpen) echo '</div>';
    ?>
</div>
