<?php
// A per-post layout: images left, main text and video right, extra text below.
if(empty($segs[1])){include __DIR__.'/content-blog-home.php';return;}
$detailId=filter_var($segs[1],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
require_once __DIR__.'/../../private/CmsPreview.php';
$article=CmsPreview::record(DB::connection(), 'blog', (int)($detailId ?: 0));
if(!$article){if(!headers_sent())http_response_code(404);echo '<p>Blog post not found.</p>';return;}
require_once __DIR__.'/blog-images.php';
require_once __DIR__.'/blog-layout-components.php';
$articleMedia=siteBlogImages((int)$article['id']);
$articleGalleryId='blog-gallery-'.(int)$article['id'];
$styleUrl=rtrim((string)($baseURL ?? ''),'/').'/css/blog-detail.css?v='.filemtime(__DIR__.'/../css/blog-detail.css');
?>
<link rel="stylesheet" href="<?= blogLayoutEscape($styleUrl) ?>">
<section class="col-lg-12 mainbody blog-detail-v1" data-blog-detail-layout="image-text" aria-labelledby="blog-article-title-<?= (int)$article['id'] ?>">
    <nav class="blog-detail-navigation" aria-label="Blog navigation"><a href="<?= blogLayoutEscape(rtrim((string)($baseURL ?? ''),'/').'/blog-index') ?>">&laquo; Back to Blog Listings</a> <span class="blog-layout-preview-label">[New layout <?= (int)$article['layout'] ?>]</span></nav>
    <h1 id="blog-article-title-<?= (int)$article['id'] ?>"><?= blogLayoutEscape($article['title']) ?></h1>
    <div class="row blog-detail-columns">
        <div class="col-12 col-md-6 blog-detail-images">
            <?= renderBlogGallery($articleMedia['gallery'],$articleGalleryId,$article['title']) ?>
        </div>
        <div class="col-12 col-md-6 blog-detail-copy">
            <div class="blog-detail-main-text"><?= $article['text'] ?></div>
            <?= renderBlogVideo($article['video'],$article['title']) ?>
        </div>
    </div>
    <?php if(trim((string)$article['text1'])!==''): ?><div class="blog-detail-additional-text"><?= $article['text1'] ?></div><?php endif; ?>
    <p class="blog-detail-date"><em>Blog Published: <?= blogLayoutEscape(date('d-m-Y',strtotime($article['date']))) ?></em></p>
</section>
