<?php
// A full-browser-width section with one published image selected per page load.
require_once __DIR__.'/../../private/CmsImages.php';
$fullBannerLibrary = new CmsImages($conn);
$fullBannerImages = array_values(array_filter($fullBannerLibrary->items($fullBannerLibrary->snapshot((int)$rowcontent['id'])), static fn($image)=>$image['published'] && $image['url']!==''));
if (!$fullBannerImages) return;
$fullBannerImage = $fullBannerImages[array_rand($fullBannerImages)];
$fullBannerEscape = static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$fullBannerBase = rtrim((string)($baseURL ?? ''),'/');
$fullBannerSrcset = [];
foreach (($fullBannerImage['variants'] ?? []) as $variant) $fullBannerSrcset[(int)$variant['width']]='/filestore/'.$variant['path'].' '.(int)$variant['width'].'w';
?>
<link rel="stylesheet" href="<?= $fullBannerEscape($fullBannerBase) ?>/css/content-banner.css?v=<?= filemtime(__DIR__.'/../css/content-banner.css') ?>">
<section id="section-<?= (int)$rowcontent['id'] ?>" class="content-full-banner" aria-label="<?= $fullBannerEscape($rowcontent['title'] ?: 'Full banner') ?>">
    <img src="<?= $fullBannerEscape($fullBannerImage['large'] ?? $fullBannerImage['display'] ?? $fullBannerImage['url']) ?>"<?= $fullBannerSrcset?' srcset="'.$fullBannerEscape(implode(', ',$fullBannerSrcset)).'" sizes="100vw"':'' ?> alt="<?= $fullBannerEscape($fullBannerImage['alt'] ?: ($rowcontent['title'] ?: 'Banner image')) ?>" loading="lazy"<?= isset($fullBannerImage['width'],$fullBannerImage['height'])?' width="'.(int)$fullBannerImage['width'].'" height="'.(int)$fullBannerImage['height'].'"':'' ?>>
</section>
