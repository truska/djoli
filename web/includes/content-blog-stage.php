<?php
// A second, independently selectable blog design, sharing the image/video renderer.
if(empty($segs[1])){include __DIR__.'/content-blog-home.php';return;}
$stageId=filter_var($segs[1],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
require_once __DIR__.'/../../private/CmsPreview.php';
$stageArticle=CmsPreview::record(DB::connection(), 'blog', (int)($stageId ?: 0));
if(!$stageArticle){if(!headers_sent())http_response_code(404);echo '<p>Blog post not found.</p>';return;}
require_once __DIR__.'/blog-images.php';
require_once __DIR__.'/blog-layout-components.php';
$stageMedia=siteBlogImages((int)$stageArticle['id']);
$stageGallery=$stageMedia['gallery'];
$stagePrefix='blog-stage-'.(int)$stageArticle['id'];
$stageVideo=renderBlogVideo($stageArticle['video'],$stageArticle['title']);
$stageHasMore=trim((string)$stageArticle['text1'])!=='';
$stageDate=strtotime($stageArticle['date']);
$stageBase=rtrim((string)($baseURL ?? ''),'/');
?>
<link rel="stylesheet" href="<?= blogLayoutEscape($stageBase) ?>/css/blog-detail.css?v=<?= filemtime(__DIR__.'/../css/blog-detail.css') ?>">
<link rel="stylesheet" href="<?= blogLayoutEscape($stageBase) ?>/css/blog-stage.css?v=<?= filemtime(__DIR__.'/../css/blog-stage.css') ?>">
<article class="blog-stage" aria-labelledby="<?= $stagePrefix ?>-title" data-blog-detail-layout="stage">
    <nav class="blog-stage-back" aria-label="Blog navigation"><a href="<?= blogLayoutEscape($stageBase.'/blog-index') ?>">&larr; Back to Blog Listings</a></nav>
    <header class="blog-stage-hero">
        <div class="blog-stage-eyebrow"><span class="blog-stage-dot" aria-hidden="true"></span> Oli’s journal <span aria-hidden="true">/</span> <time datetime="<?= blogLayoutEscape(date('Y-m-d',$stageDate)) ?>"><?= blogLayoutEscape(date('j F Y',$stageDate)) ?></time></div>
        <h1 id="<?= $stagePrefix ?>-title"><?= blogLayoutEscape($stageArticle['title']) ?></h1>
        <?php if($stageGallery || $stageVideo || $stageHasMore): ?>
        <nav class="blog-stage-jumps" aria-label="In this blog">
            <?php if($stageGallery): ?><a href="#<?= $stagePrefix ?>-photos"><span aria-hidden="true">&#8599;</span> <?= count($stageGallery)===1?'The photo':count($stageGallery).' photos' ?></a><?php endif; ?>
            <?php if($stageVideo): ?><a href="#<?= $stagePrefix ?>-video"><span aria-hidden="true">&#9655;</span> Watch the video</a><?php endif; ?>
            <?php if($stageHasMore): ?><a href="#<?= $stagePrefix ?>-more"><span aria-hidden="true">&#8595;</span> More of the story</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    </header>
    <div class="blog-stage-opening<?= !$stageGallery?' blog-stage-opening-text-only':'' ?>">
        <?php if($stageGallery): ?>
        <section class="blog-stage-photos" id="<?= $stagePrefix ?>-photos" aria-labelledby="<?= $stagePrefix ?>-photos-title">
            <div class="blog-stage-section-label"><h2 id="<?= $stagePrefix ?>-photos-title">In the frame</h2><span><?= count($stageGallery)===1?'Select to enlarge':'Select a photo to explore' ?></span></div>
            <?= renderBlogGallery($stageGallery,$stagePrefix.'-gallery',$stageArticle['title']) ?>
        </section>
        <?php endif; ?>
        <div class="blog-stage-intro"><div class="blog-stage-kicker">The story</div><div class="blog-stage-prose"><?= $stageArticle['text'] ?></div></div>
    </div>
    <?php if($stageVideo): ?>
    <section class="blog-stage-watch" id="<?= $stagePrefix ?>-video" aria-labelledby="<?= $stagePrefix ?>-video-title">
        <div class="blog-stage-watch-heading"><span class="blog-stage-play" aria-hidden="true">&#9655;</span><div class="blog-stage-kicker">Press play</div><h2 id="<?= $stagePrefix ?>-video-title">See it. Hear it.<br>Feel it.</h2></div>
        <div class="blog-stage-player"><?= $stageVideo ?></div>
    </section>
    <?php endif; ?>
    <?php if($stageHasMore): ?>
    <section class="blog-stage-more" id="<?= $stagePrefix ?>-more" aria-label="More of the story">
        <div class="blog-stage-kicker">More of the story <span aria-hidden="true">&#8595;</span></div>
        <div class="blog-stage-prose blog-stage-extra"><?= $stageArticle['text1'] ?></div>
    </section>
    <?php endif; ?>
    <footer class="blog-stage-end"><span>Thanks for being part of the story.</span><a href="<?= blogLayoutEscape($stageBase.'/blog-index') ?>">More from Oli <span aria-hidden="true">&rarr;</span></a></footer>
</article>
