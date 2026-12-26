<?php
require_once __DIR__.'/listing-heading.php';
require_once __DIR__.'/../../private/PublicReviewIndex.php';
require_once __DIR__.'/review-media.php';
$reviewIndexState=publicReviewIndexState($conn,$_GET);
$reviewIndexEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$reviewIndexBase=rtrim((string)($baseURL ?? ''),'/');
$reviewIndexPager=static function(string $location)use($reviewIndexState,$reviewIndexBase,$reviewIndexEscape):void{
    if($reviewIndexState['pages']<2)return;
    $page=$reviewIndexState['page'];$pages=$reviewIndexState['pages'];
    $numbers=array_unique(array_merge([1,$pages],range(max(1,$page-1),min($pages,$page+1))));sort($numbers);
    ?>
    <nav class="blog-index-pagination" aria-label="Review pages <?= $location ?>">
        <?php if($page>1): ?><a class="blog-index-page-direction" rel="prev" href="<?= $reviewIndexEscape(publicReviewIndexUrl($reviewIndexBase,$reviewIndexState['search'],$page-1)) ?>">&larr; Previous</a><?php else: ?><span class="blog-index-page-direction is-disabled" aria-disabled="true">&larr; Previous</span><?php endif; ?>
        <?php $previous=0;foreach($numbers as $number): ?>
            <?php if($previous && $number>$previous+1): ?><span class="blog-index-page-gap" aria-hidden="true">…</span><?php endif; ?>
            <?php if($number===$page): ?><span class="is-current" aria-current="page" aria-label="Page <?= $number ?>"><?= $number ?></span><?php else: ?><a aria-label="Page <?= $number ?>" href="<?= $reviewIndexEscape(publicReviewIndexUrl($reviewIndexBase,$reviewIndexState['search'],$number)) ?>"><?= $number ?></a><?php endif; ?>
        <?php $previous=$number;endforeach; ?>
        <?php if($page<$pages): ?><a class="blog-index-page-direction" rel="next" href="<?= $reviewIndexEscape(publicReviewIndexUrl($reviewIndexBase,$reviewIndexState['search'],$page+1)) ?>">Next &rarr;</a><?php else: ?><span class="blog-index-page-direction is-disabled" aria-disabled="true">Next &rarr;</span><?php endif; ?>
    </nav>
    <?php
};
?>
<link rel="stylesheet" href="<?= $reviewIndexEscape($reviewIndexBase) ?>/css/blog-index.css?v=<?= filemtime(__DIR__.'/../css/blog-index.css') ?>">
<link rel="stylesheet" href="<?= $reviewIndexEscape($reviewIndexBase) ?>/css/review-index.css?v=<?= filemtime(__DIR__.'/../css/review-index.css') ?>">
<section class="blog-index reviews-index review-list" aria-labelledby="review-index-title">
    <header class="blog-index-heading">
        <?= renderPublicListingHeading($rowcontent,'review-index-title','Reviews','Oli’s reviews') ?>
        <form class="blog-index-search" data-search-param="review_search" data-results-id="review-results" data-status-id="review-index-search-help" data-item-name="reviews" action="<?= $reviewIndexEscape($reviewIndexBase.'/review-index') ?>#review-results" method="get" role="search">
            <label for="review-index-search">Find a review</label>
            <div class="blog-index-search-field"><input id="review-index-search" aria-describedby="review-index-search-help" aria-controls="review-results" type="search" name="review_search" maxlength="160" value="<?= $reviewIndexEscape($reviewIndexState['search']) ?>" placeholder="Search the reviews…"><button type="submit" aria-label="Search reviews"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m16 16 5 5" stroke="currentColor" stroke-width="2"/></svg></button></div>
            <small id="review-index-search-help" role="status" aria-live="polite">Search names, organisations and review text.</small>
        </form>
    </header>
    <div id="review-results" class="blog-index-results">
        <div class="blog-index-toolbar">
            <p class="blog-index-count"><?php if($reviewIndexState['total']): ?><strong><?= $reviewIndexState['offset']+1 ?>–<?= min($reviewIndexState['offset']+$reviewIndexState['perPage'],$reviewIndexState['total']) ?></strong> of <?= $reviewIndexState['total'] ?> reviews<?php else: ?>No reviews found<?php endif; ?> <span class="blog-index-sort">· Newest first</span></p>
            <?php if($reviewIndexState['search']!==''): ?><a class="blog-index-clear" href="<?= $reviewIndexEscape(publicReviewIndexUrl($reviewIndexBase,'',1)) ?>">Clear search &times;</a><?php endif; ?>
            <?php $reviewIndexPager('top'); ?>
        </div>
        <?php if($reviewIndexState['search']!==''): ?><p class="blog-index-search-summary">Results for <strong>“<?= $reviewIndexEscape($reviewIndexState['search']) ?>”</strong></p><?php endif; ?>
        <?php if($reviewIndexState['posts']): ?>
        <div class="blog-index-grid">
            <?php foreach($reviewIndexState['posts'] as $reviewIndexPost):
                $reviewIndexPictures=siteReviewImages($conn,$reviewIndexPost);$reviewIndexCover=$reviewIndexPictures[0] ?? null;
                $reviewIndexDate=DateTimeImmutable::createFromFormat('!Y-m-d',$reviewIndexPost['date']);
                $reviewIndexDateValid=$reviewIndexDate && $reviewIndexDate->format('Y-m-d')===$reviewIndexPost['date'] && $reviewIndexPost['date']>='1000-01-01';
                $reviewIndexAttribution=implode(' · ',array_filter([trim($reviewIndexPost['from']),trim($reviewIndexPost['company'])],static fn($value)=>$value!==''));
            ?>
            <article class="blog-index-card review-index-card">
                <a class="blog-index-story" href="<?= $reviewIndexEscape($reviewIndexBase.'/dj-oli-review/'.(int)$reviewIndexPost['id']) ?>" aria-labelledby="review-index-post-<?= (int)$reviewIndexPost['id'] ?>">
                    <div class="blog-index-image"><?php if($reviewIndexCover): ?><img src="<?= $reviewIndexEscape($reviewIndexCover['url']) ?>" alt="<?= $reviewIndexEscape($reviewIndexCover['alt'] ?: $reviewIndexPost['name']) ?>" width="400" height="150" loading="lazy"><?php else: ?><div class="blog-index-placeholder" aria-hidden="true"><span>Oli’s reviews</span></div><?php endif; ?></div>
                    <div class="blog-index-card-body">
                        <?php if($reviewIndexDateValid): ?><time datetime="<?= $reviewIndexEscape($reviewIndexPost['date']) ?>"><?= $reviewIndexEscape($reviewIndexDate->format('j M Y')) ?></time><?php endif; ?>
                        <h2 id="review-index-post-<?= (int)$reviewIndexPost['id'] ?>" title="<?= $reviewIndexEscape($reviewIndexPost['name']) ?>"><?= $reviewIndexEscape($reviewIndexPost['name']) ?></h2>
                        <p><?= $reviewIndexEscape(publicReviewIndexExcerpt($reviewIndexPost)) ?></p>
                        <?php if($reviewIndexAttribution!==''): ?><div class="review-index-attribution" title="<?= $reviewIndexEscape($reviewIndexAttribution) ?>"><?= $reviewIndexEscape($reviewIndexAttribution) ?></div><?php endif; ?>
                        <span class="blog-index-read">Read full review <span aria-hidden="true">&rarr;</span></span>
                    </div>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="blog-index-empty"><h2>No matching reviews just yet.</h2><p>Try a different word or browse all the reviews.</p><?php if($reviewIndexState['search']!==''): ?><a href="<?= $reviewIndexEscape(publicReviewIndexUrl($reviewIndexBase,'',1)) ?>">Show all reviews &rarr;</a><?php endif; ?></div>
        <?php endif; ?>
        <div class="blog-index-bottom"><?php $reviewIndexPager('bottom'); ?><?php if($reviewIndexState['pages']>1): ?><span>Page <?= $reviewIndexState['page'] ?> of <?= $reviewIndexState['pages'] ?></span><?php endif; ?></div>
    </div>
</section>

<script src="<?= $reviewIndexEscape($reviewIndexBase) ?>/js/blog-index-search.js?v=<?= filemtime(__DIR__.'/../js/blog-index-search.js') ?>" defer></script>
