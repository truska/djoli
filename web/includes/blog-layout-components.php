<?php
/** Shared image/video components for current and future blog detail layouts. */
function blogLayoutEscape($value): string {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function renderBlogGallery(array $images,string $galleryId,string $articleTitle): string
{
    if(!$images)return '';
    $multiple=count($images)>1;$first=$images[0];
    $options='expand: window; zoomPosition: inner; selectorTrigger: click; cssClass: '.($multiple?'mz-show-arrows':'no-expand-thumbnails').';';
    ob_start();
    ?>
    <div class="blog-gallery" data-image-count="<?= count($images) ?>">
        <figure class="blog-gallery-main">
            <a class="MagicZoom blog-gallery-zoom" id="<?= blogLayoutEscape($galleryId) ?>" href="<?= blogLayoutEscape($first['large'] ?? $first['url']) ?>" data-options="<?= blogLayoutEscape($options) ?>" aria-label="Enlarge image: <?= blogLayoutEscape($first['alt'] ?: $articleTitle) ?>" <?php if($first['caption']!==''): ?>title="<?= blogLayoutEscape($first['caption']) ?>"<?php endif; ?>>
                <img class="img-fluid" src="<?= blogLayoutEscape($first['display'] ?? $first['url']) ?>" alt="<?= blogLayoutEscape($first['alt'] ?: $articleTitle) ?>" decoding="async">
            </a>
            <?php if(!$multiple && $first['caption']!==''): ?><figcaption><?= blogLayoutEscape($first['caption']) ?></figcaption><?php endif; ?>
        </figure>
        <?php if($multiple): ?>
        <div class="blog-gallery-thumbnails" role="group" aria-label="Blog photographs">
            <?php foreach($images as $index=>$image): ?>
            <figure class="blog-gallery-thumbnail">
                <a href="<?= blogLayoutEscape($image['large'] ?? $image['url']) ?>" data-zoom-id="<?= blogLayoutEscape($galleryId) ?>" data-image="<?= blogLayoutEscape($image['display'] ?? $image['url']) ?>" aria-label="Show image <?= $index+1 ?>: <?= blogLayoutEscape($image['alt'] ?: $articleTitle) ?>" <?php if($image['caption']!==''): ?>title="<?= blogLayoutEscape($image['caption']) ?>"<?php endif; ?>>
                    <img src="<?= blogLayoutEscape($image['url']) ?>" alt="<?= blogLayoutEscape($image['alt'] ?: $articleTitle) ?>" loading="lazy" decoding="async">
                </a>
                <?php if($image['caption']!==''): ?><figcaption><?= blogLayoutEscape($image['caption']) ?></figcaption><?php endif; ?>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
function renderBlogVideo(?string $video,string $articleTitle): string
{
    $video=trim((string)$video);
    if(!preg_match('/^[0-9]+(?:\?h=[a-zA-Z0-9]+)?$/D',$video))return '';
    return '<div class="blog-detail-video"><iframe src="'.blogLayoutEscape('https://player.vimeo.com/video/'.$video).'" title="'.blogLayoutEscape('Vimeo video: '.$articleTitle).'" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>';
}
