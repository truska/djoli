<?php
// A normal stacked content record, using the same image library as other sections.
require_once __DIR__.'/../../private/CmsImages.php';
$bannerLibrary = new CmsImages($conn);
$bannerItems = array_values(array_filter($bannerLibrary->items($bannerLibrary->snapshot((int)$rowcontent['id'])), static fn($image)=>$image['published'] && $image['url']!==''));
if (!$bannerItems) return;
$bannerEscape = static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$bannerBase = rtrim((string)($baseURL ?? ''),'/');
$bannerId = 'section-banner-'.(int)$rowcontent['id'];
$bannerMultiple = count($bannerItems)>1;
?>
<link rel="stylesheet" href="<?= $bannerEscape($bannerBase) ?>/css/content-banner.css?v=<?= filemtime(__DIR__.'/../css/content-banner.css') ?>">
<section id="section-<?= (int)$rowcontent['id'] ?>" class="content-banner-section" aria-label="<?= $bannerEscape($rowcontent['title'] ?: 'Image banner') ?>">
    <div id="<?= $bannerId ?>" class="carousel slide" data-bs-interval="false" aria-roledescription="<?= $bannerMultiple?'carousel':'image banner' ?>">
        <div class="carousel-inner">
            <?php foreach ($bannerItems as $bannerIndex=>$bannerImage):
                $bannerSrc = $bannerImage['large'] ?? $bannerImage['display'] ?? $bannerImage['url'];
                $bannerSrcset = [];
                foreach (($bannerImage['variants'] ?? []) as $bannerVariant) $bannerSrcset[(int)$bannerVariant['width']]='/filestore/'.$bannerVariant['path'].' '.(int)$bannerVariant['width'].'w';
            ?>
            <figure class="carousel-item<?= $bannerIndex===0?' active':'' ?>"<?= $bannerMultiple?' role="group" aria-roledescription="slide" aria-label="'.($bannerIndex+1).' of '.count($bannerItems).'"':'' ?>>
                <img src="<?= $bannerEscape($bannerSrc) ?>"<?= $bannerSrcset?' srcset="'.$bannerEscape(implode(', ',$bannerSrcset)).'" sizes="(min-width:1400px) 1320px, 100vw"':'' ?> alt="<?= $bannerEscape($bannerImage['alt'] ?: ($rowcontent['title'] ?: 'Image banner')) ?>" loading="lazy"<?= isset($bannerImage['width'],$bannerImage['height'])?' width="'.(int)$bannerImage['width'].'" height="'.(int)$bannerImage['height'].'"':'' ?>>
                <?php if (trim((string)($bannerImage['caption'] ?? ''))!==''): ?><figcaption><?= $bannerEscape($bannerImage['caption']) ?></figcaption><?php endif; ?>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php if ($bannerMultiple): ?>
        <nav class="content-banner-controls" aria-label="Banner images">
            <button type="button" data-bs-target="#<?= $bannerId ?>" data-bs-slide="prev" aria-label="Previous banner image">&larr; Previous</button>
            <div class="content-banner-indicators">
                <?php foreach ($bannerItems as $bannerIndex=>$bannerImage): ?><button type="button" data-bs-target="#<?= $bannerId ?>" data-bs-slide-to="<?= $bannerIndex ?>" class="<?= $bannerIndex===0?'active':'' ?>"<?= $bannerIndex===0?' aria-current="true"':'' ?> aria-label="Show banner image <?= $bannerIndex+1 ?>"><?= $bannerIndex+1 ?></button><?php endforeach; ?>
            </div>
            <button type="button" data-bs-target="#<?= $bannerId ?>" data-bs-slide="next" aria-label="Next banner image">Next &rarr;</button>
        </nav>
        <?php endif; ?>
    </div>
</section>

<?php if (empty($contentBannerScriptLoaded)): $contentBannerScriptLoaded=true; ?>
<script src="<?= $bannerEscape($bannerBase) ?>/js/content-banner.js?v=<?= filemtime(__DIR__.'/../js/content-banner.js') ?>" defer></script>
<?php endif; ?>
