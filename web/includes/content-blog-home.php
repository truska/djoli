<?php
require_once __DIR__.'/listing-heading.php';
// The homepage uses the shared recent-blog cards; the full index retains search and pagination.
$isFullBlogIndex=($segs[0] ?? '')==='blog-index' || (($segs[0] ?? '')==='dj-oli-blog' && empty($segs[1]));
if (!$isFullBlogIndex) { include __DIR__.'/content-blog-related.php'; return; }
// The bare article route includes this through both its detail and listing elements.
if(($segs[0] ?? '')==='dj-oli-blog'){if(!empty($publicBlogIndexRendered))return;$publicBlogIndexRendered=true;}
require_once __DIR__.'/../../private/PublicBlogIndex.php';
require_once __DIR__.'/blog-index-cards.php';
$indexState=publicBlogIndexState($conn,$_GET);
$indexEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$indexBase=rtrim((string)($baseURL ?? ''),'/');
$indexPager=static function(string $location)use($indexState,$indexBase,$indexEscape):void{
    if($indexState['pages']<2)return;
    $page=$indexState['page'];$pages=$indexState['pages'];
    $numbers=array_unique(array_merge([1,$pages],range(max(1,$page-1),min($pages,$page+1))));sort($numbers);
    ?>
    <nav class="blog-index-pagination" aria-label="Blog pages <?= $location ?>">
        <?php if($page>1): ?><a class="blog-index-page-direction" rel="prev" href="<?= $indexEscape(publicBlogIndexUrl($indexBase,$indexState['search'],$page-1)) ?>">&larr; Previous</a><?php else: ?><span class="blog-index-page-direction is-disabled" aria-disabled="true">&larr; Previous</span><?php endif; ?>
        <?php $previous=0;foreach($numbers as $number): ?>
            <?php if($previous && $number>$previous+1): ?><span class="blog-index-page-gap" aria-hidden="true">…</span><?php endif; ?>
            <?php if($number===$page): ?><span class="is-current" aria-current="page" aria-label="Page <?= $number ?>"><?= $number ?></span><?php else: ?><a aria-label="Page <?= $number ?>" href="<?= $indexEscape(publicBlogIndexUrl($indexBase,$indexState['search'],$number)) ?>"><?= $number ?></a><?php endif; ?>
        <?php $previous=$number;endforeach; ?>
        <?php if($page<$pages): ?><a class="blog-index-page-direction" rel="next" href="<?= $indexEscape(publicBlogIndexUrl($indexBase,$indexState['search'],$page+1)) ?>">Next &rarr;</a><?php else: ?><span class="blog-index-page-direction is-disabled" aria-disabled="true">Next &rarr;</span><?php endif; ?>
    </nav>
    <?php
};
?>
<link rel="stylesheet" href="<?= $indexEscape($indexBase) ?>/css/blog-index.css?v=<?= filemtime(__DIR__.'/../css/blog-index.css') ?>">
<section class="blog-index" aria-labelledby="blog-index-title">
    <header class="blog-index-heading">
        <?= renderPublicListingHeading($rowcontent,'blog-index-title','Blogs','Oli’s journal') ?>
        <form class="blog-index-search" action="<?= $indexEscape($indexBase.'/blog-index') ?>#blog-results" method="get" role="search">
            <label for="blog-index-search">Find a story</label>
            <div class="blog-index-search-field"><input id="blog-index-search" aria-describedby="blog-index-search-help" aria-controls="blog-results" type="search" name="blog_search" maxlength="160" value="<?= $indexEscape($indexState['search']) ?>" placeholder="Search the blog…"><button type="submit" aria-label="Search blogs"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m16 16 5 5" stroke="currentColor" stroke-width="2"/></svg></button></div>
            <small id="blog-index-search-help" role="status" aria-live="polite">Search titles and story text.</small>
        </form>
    </header>
    <div id="blog-results" class="blog-index-results">
        <div class="blog-index-toolbar">
            <p class="blog-index-count"><?php if($indexState['total']): ?><strong><?= $indexState['offset']+1 ?>–<?= min($indexState['offset']+$indexState['perPage'],$indexState['total']) ?></strong> of <?= $indexState['total'] ?> stories<?php else: ?>No stories found<?php endif; ?> <span class="blog-index-sort">· Newest first</span></p>
            <?php if($indexState['search']!==''): ?><a class="blog-index-clear" href="<?= $indexEscape(publicBlogIndexUrl($indexBase,'',1)) ?>">Clear search &times;</a><?php endif; ?>
            <?php $indexPager('top'); ?>
        </div>
        <?php if($indexState['search']!==''): ?><p class="blog-index-search-summary">Results for <strong>“<?= $indexEscape($indexState['search']) ?>”</strong></p><?php endif; ?>
        <?php if($indexState['posts']): ?>
        <?= renderPublicBlogCards($indexState['posts'],$indexBase) ?>
        <?php else: ?>
        <div class="blog-index-empty"><h2>No matching stories just yet.</h2><p>Try a different word or browse all the stories.</p><?php if($indexState['search']!==''): ?><a href="<?= $indexEscape(publicBlogIndexUrl($indexBase,'',1)) ?>">Show all stories &rarr;</a><?php endif; ?></div>
        <?php endif; ?>
        <div class="blog-index-bottom"><?php $indexPager('bottom'); ?><?php if($indexState['pages']>1): ?><span>Page <?= $indexState['page'] ?> of <?= $indexState['pages'] ?></span><?php endif; ?></div>
    </div>
</section>

<script src="<?= $indexEscape($indexBase) ?>/js/blog-index-search.js?v=<?= filemtime(__DIR__.'/../js/blog-index-search.js') ?>" defer></script>
