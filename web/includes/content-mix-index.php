<?php
require_once __DIR__.'/listing-heading.php';
require_once __DIR__.'/../../private/PublicMixIndex.php';
require_once __DIR__.'/../../private/MediaLinks.php';
require_once __DIR__.'/../../private/CmsImages.php';
$mixArtworkLibrary=new CmsImages($conn,null,'mix');
$mixState=publicMixIndexState($conn,$_GET);
$mixEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$mixBase=rtrim((string)($baseURL ?? ''),'/');
$mixPager=static function(string $location)use($mixState,$mixBase,$mixEscape):void{
    if($mixState['pages']<2)return;
    $page=$mixState['page'];$pages=$mixState['pages'];
    $numbers=array_unique(array_merge([1,$pages],range(max(1,$page-1),min($pages,$page+1))));sort($numbers);
    ?>
    <nav class="blog-index-pagination" aria-label="Mix pages <?= $location ?>">
        <?php if($page>1): ?><a class="blog-index-page-direction" rel="prev" href="<?= $mixEscape(publicMixIndexUrl($mixBase,$mixState['search'],$page-1)) ?>">&larr; Previous</a><?php else: ?><span class="blog-index-page-direction is-disabled" aria-disabled="true">&larr; Previous</span><?php endif; ?>
        <?php $previous=0;foreach($numbers as $number): ?>
            <?php if($previous && $number>$previous+1): ?><span class="blog-index-page-gap" aria-hidden="true">…</span><?php endif; ?>
            <?php if($number===$page): ?><span class="is-current" aria-current="page" aria-label="Page <?= $number ?>"><?= $number ?></span><?php else: ?><a aria-label="Page <?= $number ?>" href="<?= $mixEscape(publicMixIndexUrl($mixBase,$mixState['search'],$number)) ?>"><?= $number ?></a><?php endif; ?>
        <?php $previous=$number;endforeach; ?>
        <?php if($page<$pages): ?><a class="blog-index-page-direction" rel="next" href="<?= $mixEscape(publicMixIndexUrl($mixBase,$mixState['search'],$page+1)) ?>">Next &rarr;</a><?php else: ?><span class="blog-index-page-direction is-disabled" aria-disabled="true">Next &rarr;</span><?php endif; ?>
    </nav>
    <?php
};
?>
<link rel="stylesheet" href="<?= $mixEscape($mixBase) ?>/css/blog-index.css?v=<?= filemtime(__DIR__.'/../css/blog-index.css') ?>">
<link rel="stylesheet" href="<?= $mixEscape($mixBase) ?>/css/mix-index.css?v=<?= filemtime(__DIR__.'/../css/mix-index.css') ?>">
<section class="blog-index mixes-index" aria-labelledby="mix-index-title">
    <header class="blog-index-heading">
        <?= renderPublicListingHeading($rowcontent,'mix-index-title','Mixes','Oli’s mixes') ?>
        <form class="blog-index-search" data-search-param="mix_search" data-results-id="mix-results" data-status-id="mix-index-search-help" data-item-name="mixes" action="<?= $mixEscape($mixBase.'/my-mixes') ?>#mix-results" method="get" role="search">
            <label for="mix-index-search">Find a mix</label>
            <div class="blog-index-search-field"><input id="mix-index-search" aria-describedby="mix-index-search-help" aria-controls="mix-results" type="search" name="mix_search" maxlength="160" value="<?= $mixEscape($mixState['search']) ?>" placeholder="Search the mixes…"><button type="submit" aria-label="Search mixes"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m16 16 5 5" stroke="currentColor" stroke-width="2"/></svg></button></div>
            <small id="mix-index-search-help" role="status" aria-live="polite">Search mix titles.</small>
        </form>
    </header>
    <div id="mix-results" class="blog-index-results">
        <div class="blog-index-toolbar">
            <p class="blog-index-count"><?php if($mixState['total']): ?><strong><?= $mixState['offset']+1 ?>–<?= min($mixState['offset']+$mixState['perPage'],$mixState['total']) ?></strong> of <?= $mixState['total'] ?> mixes<?php else: ?>No mixes found<?php endif; ?> <span class="blog-index-sort">· Newest first</span></p>
            <?php if($mixState['search']!==''): ?><a class="blog-index-clear" href="<?= $mixEscape(publicMixIndexUrl($mixBase,'',1)) ?>">Clear search &times;</a><?php endif; ?>
            <?php $mixPager('top'); ?>
        </div>
        <?php if($mixState['search']!==''): ?><p class="blog-index-search-summary">Results for <strong>“<?= $mixEscape($mixState['search']) ?>”</strong></p><?php endif; ?>
        <?php if($mixState['posts']): ?>
        <div class="blog-index-grid">
            <?php foreach($mixState['posts'] as $mixPost):
                $mixItems=array_values(array_filter($mixArtworkLibrary->items($mixArtworkLibrary->snapshot((int)$mixPost['id'])),static fn($item)=>$item['published'] && $item['url']!==''));
                $mixCover=$mixItems[0] ?? null;
                $mixPhoto=$mixCover?(isset($mixCover['variants']['sm'])?'/filestore/'.$mixCover['variants']['sm']['path']:$mixCover['url']):'';
                $mixDate=strtotime($mixPost['date']);$mixUrl=cmsFeedUrl($mixPost);
            ?>
            <article class="blog-index-card mix-index-card">
                <?php if($mixUrl): ?><a class="blog-index-story" href="<?= $mixEscape($mixUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $mixEscape($mixPost['title'].' — Listen on Mixcloud (opens in a new tab)') ?>"><?php else: ?><div class="blog-index-story mix-index-unavailable"><?php endif; ?>
                    <div class="blog-index-image"><?php if($mixPhoto!==''): ?><img src="<?= $mixEscape($mixPhoto) ?>" alt="<?= $mixEscape(($mixCover['alt'] ?? '') ?: $mixPost['title']) ?>" width="300" height="210" loading="lazy"><?php else: ?><div class="blog-index-placeholder" aria-hidden="true"><span>Oli’s mixes</span></div><?php endif; ?></div>
                    <div class="blog-index-card-body"><time datetime="<?= date('Y-m-d',$mixDate) ?>"><?= $mixEscape(date('j M Y',$mixDate)) ?></time><h2 title="<?= $mixEscape($mixPost['title']) ?>"><?= $mixEscape($mixPost['title']) ?></h2><span class="blog-index-read"><?= $mixUrl?'Listen on Mixcloud':'Link unavailable' ?> <span aria-hidden="true"><?= $mixUrl?'&#8599;':'—' ?></span></span></div>
                <?php if($mixUrl): ?></a><?php else: ?></div><?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="blog-index-empty"><h2>No matching mixes just yet.</h2><p>Try a different word or browse all the mixes.</p><?php if($mixState['search']!==''): ?><a href="<?= $mixEscape(publicMixIndexUrl($mixBase,'',1)) ?>">Show all mixes &rarr;</a><?php endif; ?></div>
        <?php endif; ?>
        <div class="blog-index-bottom"><?php $mixPager('bottom'); ?><?php if($mixState['pages']>1): ?><span>Page <?= $mixState['page'] ?> of <?= $mixState['pages'] ?></span><?php endif; ?></div>
    </div>
</section>

<script src="<?= $mixEscape($mixBase) ?>/js/blog-index-search.js?v=<?= filemtime(__DIR__.'/../js/blog-index-search.js') ?>" defer></script>
