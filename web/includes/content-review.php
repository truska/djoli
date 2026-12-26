<?php
if(!isset($segs[1]) || $segs[1]===''){include __DIR__.'/content-reviews-home.php';return;}
$reviewId=filter_var($segs[1],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$detailReview=$reviewId?DB::query("SELECT * FROM testimonial WHERE id=? AND showonweb='Yes' AND archived=0",[$reviewId])->fetch():false;
require_once __DIR__.'/blog-layout-components.php';
$reviewBase=rtrim((string)($baseURL ?? ''),'/');
if(!$detailReview){if(!headers_sent())http_response_code(404);echo '<section class="mainbody"><h1>Review not found</h1><p><a href="'.blogLayoutEscape($reviewBase.'/review-index').'">Back to Reviews</a></p></section>';return;}
require_once __DIR__.'/review-media.php';
$reviewPictures=siteReviewImages($conn,$detailReview);
$reviewVideo=renderBlogVideo($detailReview['video'],$detailReview['name']);
$reviewWebsite=filter_var($detailReview['url'],FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($detailReview['url'],PHP_URL_SCHEME) ?? ''),['http','https'],true)?$detailReview['url']:null;
$reviewDate=DateTimeImmutable::createFromFormat('!Y-m-d',$detailReview['date']);
$reviewDateValid=$reviewDate && $reviewDate->format('Y-m-d')===$detailReview['date'] && $detailReview['date']>='1000-01-01';
?>
<link rel="stylesheet" href="<?= blogLayoutEscape($reviewBase) ?>/css/blog-detail.css?v=<?= filemtime(__DIR__.'/../css/blog-detail.css') ?>">
<link rel="stylesheet" href="<?= blogLayoutEscape($reviewBase) ?>/css/reviews.css?v=<?= filemtime(__DIR__.'/../css/reviews.css') ?>">
<article class="review-detail" aria-labelledby="review-title-<?= (int)$detailReview['id'] ?>">
    <nav class="review-navigation" aria-label="Review navigation"><a href="<?= blogLayoutEscape($reviewBase.'/review-index') ?>">&larr; Back to Reviews</a></nav>
    <header class="review-heading"><div class="review-kicker">Reviews &amp; testimonials</div><h1 id="review-title-<?= (int)$detailReview['id'] ?>"><?= blogLayoutEscape($detailReview['name']) ?></h1><?php if($reviewDateValid): ?><time datetime="<?= blogLayoutEscape($detailReview['date']) ?>"><?= blogLayoutEscape($reviewDate->format('j F Y')) ?></time><?php endif; ?></header>
    <div class="review-detail-grid<?= !$reviewPictures?' review-detail-text-only':'' ?>">
        <?php if($reviewPictures): ?><div class="review-images"><?= renderBlogGallery($reviewPictures,'review-gallery-'.(int)$detailReview['id'],$detailReview['name']) ?></div><?php endif; ?>
        <div class="review-copy-panel"><div class="review-copy"><?= $detailReview['text'] ?></div>
            <footer class="review-attribution">
                <?php if(trim($detailReview['from'])!==''): ?><p class="review-from"><?= blogLayoutEscape($detailReview['from']) ?></p><?php endif; ?>
                <?php if(trim($detailReview['company'])!==''): ?><p><?php if($reviewWebsite): ?><a href="<?= blogLayoutEscape($reviewWebsite) ?>" target="_blank" rel="noopener noreferrer"><?= blogLayoutEscape($detailReview['company']) ?> <span aria-hidden="true">&#8599;</span></a><?php else: ?><?= blogLayoutEscape($detailReview['company']) ?><?php endif; ?></p><?php elseif($reviewWebsite): ?><p><a href="<?= blogLayoutEscape($reviewWebsite) ?>" target="_blank" rel="noopener noreferrer">Visit website <span aria-hidden="true">&#8599;</span></a></p><?php endif; ?>
            </footer>
            <?= $reviewVideo ?>
        </div>
    </div>
</article>
