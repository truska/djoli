<?php
require_once __DIR__.'/../../private/CmsImages.php';
$sectionImageLibrary = new CmsImages(DB::connection());
$sectionImageSnapshot = $sectionImageLibrary->snapshot((int)$rowcontent['id']);
$sectionImages = array_values(array_filter($sectionImageLibrary->items($sectionImageSnapshot),static fn($item)=>$item['published'] && $item['url']!==''));
$escapeImage = static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
if(count($sectionImages)===1){
    $item=$sectionImages[0];$srcset=[];
    foreach(($item['variants'] ?? []) as $variant)$srcset[(int)$variant['width']]='/filestore/'.$variant['path'].' '.(int)$variant['width'].'w';
    echo '<img class="img-fluid" src="'.$escapeImage($item['display'] ?? $item['url']).'" alt="'.$escapeImage($item['alt'] ?: ($rowcontent['title'] ?? '')).'" loading="lazy"';
    if($srcset)echo ' srcset="'.$escapeImage(implode(', ',array_values($srcset))).'" sizes="(min-width: 992px) 40vw, 100vw" width="'.(int)$item['width'].'" height="'.(int)$item['height'].'"';
    echo '>';
    if($item['caption']!=='')echo '<p class="image-caption">'.$escapeImage($item['caption']).'</p>';
}elseif($sectionImages){
    $item=$sectionImages[0];$zoomId='content-gallery-'.(int)$rowcontent['id'];
    echo '<div class="row"><div class="col-12 slideshowsm"><a class="MagicZoom" data-options="zoomMode: off" id="'.$zoomId.'" href="'.$escapeImage($item['large'] ?? $item['url']).'"><img class="img-fluid" src="'.$escapeImage($item['display'] ?? $item['url']).'" alt="'.$escapeImage($item['alt']).'" loading="lazy"></a></div>';
    foreach($sectionImages as $item){
        echo '<div class="col-4 slideshowsm"><a data-zoom-id="'.$zoomId.'" data-image="'.$escapeImage($item['display'] ?? $item['url']).'" href="'.$escapeImage($item['large'] ?? $item['url']).'"><img class="img-fluid" src="'.$escapeImage($item['url']).'" alt="'.$escapeImage($item['alt']).'" loading="lazy"></a>';
        if($item['caption']!=='')echo '<p class="image-caption">'.$escapeImage($item['caption']).'</p>';
        echo '</div>';
    }
    echo '</div>';
}
