<?php
require_once __DIR__.'/../../private/StandardPageLayout.php';
require_once __DIR__.'/../../private/CmsImages.php';
require_once __DIR__.'/blog-layout-components.php';
// Also works when selected for a single section on an original standard page.
$standardOrdinal = isset($standardSectionOrdinal) && $standardSectionOrdinal > 0 ? $standardSectionOrdinal : (int)DB::run($conn,
    "SELECT COUNT(*) FROM content c JOIN layout l ON l.id=c.layout WHERE c.page=? AND l.url IN ('content-standard.php','content-standard-stage.php') AND c.showonweb='Yes' AND c.archived=0 AND (c.sort<? OR (c.sort=? AND c.id<=?))",
    [$rowcontent['page'],$rowcontent['sort'],$rowcontent['sort'],$rowcontent['id']])->fetchColumn();
$standardSettings = standardSectionPresentation($rowcontent, $standardOrdinal);
$standardImageLibrary = new CmsImages($conn);
$standardImages = array_values(array_filter($standardImageLibrary->items($standardImageLibrary->snapshot((int)$rowcontent['id'])), static fn($image) => $image['published'] && $image['url'] !== ''));
$standardHeading = $rowcontent['heading'] ?: $rowcontent['title'];
$standardVideo = renderBlogVideo($rowcontent['video'] ?? '', $standardHeading);
$standardHasMedia = (bool)($standardImages || $standardVideo);
$standardId = 'section-'.(int)$rowcontent['id'];
$standardBase = rtrim((string)($baseURL ?? ''), '/');
?>
<?php if (!isset($standardSections)): ?>
<link rel="stylesheet" href="<?= blogLayoutEscape($standardBase) ?>/css/standard-stage.css?v=<?= filemtime(__DIR__.'/../css/standard-stage.css') ?>">
<link rel="stylesheet" href="<?= blogLayoutEscape($standardBase) ?>/css/blog-detail.css?v=<?= filemtime(__DIR__.'/../css/blog-detail.css') ?>">
<?php endif; ?>
<section id="<?= $standardId ?>" class="standard-stage-section standard-stage-<?= $standardSettings['background'] ?><?= $standardSettings['reverse']?' standard-stage-reverse':'' ?><?= !$standardHasMedia?' standard-stage-text-only':'' ?><?= $standardSettings['stacked']?' standard-stage-stacked':'' ?>" aria-labelledby="<?= $standardId ?>-title" style="--section-text:<?= $standardSettings['text'] ?>fr;--section-media:<?= $standardSettings['media'] ?>fr;--section-align:<?= $standardSettings['align'] ?>;">
    <header class="standard-stage-heading">
        <?php if (!empty($rowcontent['subheading'])): ?><p class="standard-stage-subheading"><span aria-hidden="true"></span><?= blogLayoutEscape($rowcontent['subheading']) ?></p><?php endif; ?>
        <h2 id="<?= $standardId ?>-title" class="<?= ($rowcontent['showheading'] ?? 'No')==='Yes'?'standard-stage-title':'visually-hidden' ?>"><?= blogLayoutEscape($standardHeading) ?></h2>
    </header>
    <div class="standard-stage-grid">
        <div class="standard-stage-copy">
            <div class="standard-stage-prose"><?= $rowcontent['text'] ?></div>
            <?php if (!empty($rowcontent['subheading1'])): ?><h3 class="standard-stage-secondary-title"><?= blogLayoutEscape($rowcontent['subheading1']) ?></h3><?php endif; ?>
            <?php foreach (['text1','text2','text3'] as $standardField): if (standardSectionHasText($rowcontent[$standardField] ?? '')): ?><div class="standard-stage-prose standard-stage-extra"><?= $rowcontent[$standardField] ?></div><?php endif; endforeach; ?>
        </div>
        <?php if ($standardHasMedia): ?>
        <div class="standard-stage-media">
            <?php if ($standardImages): ?><?= renderBlogGallery($standardImages, $standardId.'-gallery', $standardHeading) ?><?php endif; ?>
            <?php if ($standardVideo): ?><div class="standard-stage-video"><?= $standardVideo ?></div><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
