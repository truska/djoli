<?php
// A regular CMS content layout: select it anywhere an eight-post preview is wanted.
require_once __DIR__.'/blog-index-cards.php';
$relatedArticleRoute=($segs[0] ?? '')==='dj-oli-blog' && isset($segs[1]) && $segs[1]!=='';
$relatedExcludeId=(int)($relatedBlogExcludeId ?? ($relatedArticleRoute?($segs[1] ?? 0):0));
require_once __DIR__.'/../../private/CmsPreview.php';
if($relatedArticleRoute && ($relatedExcludeId<1 || !CmsPreview::record($conn,'blog',$relatedExcludeId)))return;
$relatedPosts=publicBlogRelatedPosts($conn,$relatedExcludeId);
if(!$relatedPosts)return;
$relatedBase=rtrim((string)($baseURL ?? ''),'/');
$relatedEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$relatedSectionId='related-blogs-'.(int)($rowcontent['id'] ?? 0);
$relatedHeading=trim((string)($rowcontent['heading'] ?? '')) ?: 'See Recent Blogs';
?>
<link rel="stylesheet" href="<?= $relatedEscape($relatedBase) ?>/css/blog-index.css?v=<?= filemtime(__DIR__.'/../css/blog-index.css') ?>">
<link rel="stylesheet" href="<?= $relatedEscape($relatedBase) ?>/css/blog-related.css?v=<?= filemtime(__DIR__.'/../css/blog-related.css') ?>">
<section class="blog-index blog-related" aria-labelledby="<?= $relatedSectionId ?>-title">
    <header class="blog-index-heading blog-related-heading">
        <h2 id="<?= $relatedSectionId ?>-title"><?= $relatedEscape($relatedHeading) ?></h2>
        <a class="blog-related-all" href="<?= $relatedEscape($relatedBase.'/blog-index') ?>">View all blogs <span aria-hidden="true">&rarr;</span></a>
    </header>
    <?= renderPublicBlogCards($relatedPosts,$relatedBase,$relatedSectionId.'-post') ?>
</section>
