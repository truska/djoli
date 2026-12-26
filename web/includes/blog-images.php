<?php
require_once __DIR__.'/../../private/CmsImages.php';
function siteBlogImages(int $id): array
{
    static $cache=[];
    if(isset($cache[$id]))return $cache[$id];
    $library=new CmsImages(DB::connection(),null,'blog');
    $items=array_values(array_filter($library->items($library->snapshot($id)),static fn($item)=>$item['published'] && $item['url']!==''));
    $gallery=array_values(array_filter($items,static fn($item)=>!$item['coverOnly']));$cover=null;
    foreach($items as $item){if($item['cover']){$cover=$item;break;}}
    $cover=$cover ?? ($gallery[0] ?? null);
    if($cover && isset($cover['variants']['sm']))$cover['url']='/filestore/'.$cover['variants']['sm']['path'];
    return $cache[$id]=['gallery'=>$gallery,'cover'=>$cover];
}
