<?php
// Reusable content layout: alternation follows the order of visible story elements.
require_once __DIR__.'/../../private/CmsImages.php';
require_once __DIR__.'/blog-layout-components.php';
$storyOrdinal=(int)DB::run($conn,"SELECT COUNT(*) FROM content WHERE page=? AND layout=? AND showonweb='Yes' AND archived=0 AND (sort<? OR (sort=? AND id<=?))",[$rowcontent['page'],$rowcontent['layout'],$rowcontent['sort'],$rowcontent['sort'],$rowcontent['id']])->fetchColumn();
$storyImageService=new CmsImages($conn);
$storyPictures=array_values(array_filter($storyImageService->items($storyImageService->snapshot((int)$rowcontent['id'])),static fn($image)=>$image['published'] && $image['url']!==''));
$storyHeading=$rowcontent['heading'] ?: $rowcontent['title'];
$storyVideo=renderBlogVideo($rowcontent['video'],$storyHeading);
$storyHasMedia=(bool)($storyPictures || $storyVideo);
$storyHasText=static fn($html)=>preg_replace('/[\s\x{00a0}]+/u','',html_entity_decode(strip_tags((string)$html),ENT_QUOTES|ENT_HTML5,'UTF-8'))!=='' || preg_match('/<(?:img|iframe|video)\b/i',(string)$html);
$storyStyleBase=rtrim((string)($baseURL ?? ''),'/');
?>
<link rel="stylesheet" href="<?= blogLayoutEscape($storyStyleBase) ?>/css/story-home.css?v=<?= filemtime(__DIR__.'/../css/story-home.css') ?>">
<link rel="stylesheet" href="<?= blogLayoutEscape($storyStyleBase) ?>/css/blog-detail.css?v=<?= filemtime(__DIR__.'/../css/blog-detail.css') ?>">
<section id="story-<?= (int)$rowcontent['id'] ?>" class="story-block<?= $storyOrdinal%2===0?' story-block-reverse':'' ?><?= !$storyHasMedia?' story-block-text-only':'' ?>" aria-labelledby="story-title-<?= (int)$rowcontent['id'] ?>">
    <div class="story-copy">
        <div class="story-label"><span class="story-number" aria-hidden="true"><?= str_pad((string)$storyOrdinal,2,'0',STR_PAD_LEFT) ?></span><?php if($rowcontent['subheading']): ?><span><?= blogLayoutEscape($rowcontent['subheading']) ?></span><?php endif; ?></div>
        <?php if($rowcontent['showheading']==='Yes'): ?><h2 class="story-title" id="story-title-<?= (int)$rowcontent['id'] ?>"><?= blogLayoutEscape($storyHeading) ?></h2><?php else: ?><h2 class="visually-hidden" id="story-title-<?= (int)$rowcontent['id'] ?>"><?= blogLayoutEscape($storyHeading) ?></h2><?php endif; ?>
        <div class="story-prose"><?= $rowcontent['text'] ?>
            <?php if($rowcontent['subheading1']): ?><h3><?= blogLayoutEscape($rowcontent['subheading1']) ?></h3><?php endif; ?>
            <?php foreach(['text1','text2','text3'] as $storyField): if($storyHasText($rowcontent[$storyField] ?? '')): ?><div class="story-extra"><?= $rowcontent[$storyField] ?></div><?php endif; endforeach; ?>
        </div>
    </div>
    <?php if($storyHasMedia): ?><div class="story-media"><?php if($storyPictures): ?><div class="story-photo-frame"><?= renderBlogGallery($storyPictures,'story-gallery-'.(int)$rowcontent['id'],$storyHeading) ?></div><?php endif; ?><?= $storyVideo ?></div><?php endif; ?>
</section>
