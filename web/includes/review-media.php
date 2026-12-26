<?php
/** Read existing review images and asset metadata without changing gallery records. */
require_once __DIR__.'/../../private/CmsImages.php';
function siteReviewLegacyImage(string $name,string $preferred='images/reviews'): ?array
{
    if($name==='' || basename($name)!==$name)return null;
    $root=realpath(__DIR__.'/../filestore');
    if(!preg_match('~^images/(reviews|blog|content)(?:/(?:xs|sm|md|lg|originals))?/?$~D',$preferred))$preferred='images/reviews';
    $folders=array_unique([rtrim($preferred,'/'),'images/reviews','images/blog','images/content']);
    foreach($folders as $folder){
        $files=[];
        foreach(['originals/','lg/','md/','','sm/','xs/'] as $size){
            $relative=$folder.'/'.$size.$name;$path=realpath($root.'/'.$relative);
            if(!$path || !str_starts_with($path,$root.DIRECTORY_SEPARATOR)||!is_file($path))continue;
            $dimensions=@getimagesize($path);if($dimensions)$files[]=['path'=>'/filestore/'.$relative,'width'=>$dimensions[0],'pixels'=>$dimensions[0]*$dimensions[1]];
        }
        if(!$files)continue;
        usort($files,static fn($a,$b)=>$a['pixels']<=>$b['pixels']);$largest=end($files);$small=$largest;
        foreach($files as $file){if($file['width']>=300){$small=$file;break;}}
        return ['url'=>$small['path'],'display'=>$largest['path'],'large'=>$largest['path'],'alt'=>'','caption'=>''];
    }
    return null;
}
function siteReviewImages(PDO $db,array $review): array
{
    $images=[];$seen=[];
    $rows=DB::run($db,"SELECT * FROM gallery WHERE form_id=27 AND record_id=? AND showonweb='Yes' AND archived=0 ORDER BY sort,id",[$review['id']])->fetchAll();
    if(trim((string)$review['image'])!=='')array_unshift($rows,['image'=>$review['image'],'folder_name'=>'images/reviews','asset_id'=>null,'alttag'=>$review['name'],'caption'=>'']);
    foreach($rows as $row){
        $key=$row['asset_id'] ?: $row['image'];if(isset($seen[$key]))continue;$seen[$key]=true;
        if($row['asset_id']){
            $asset=DB::run($db,'SELECT * FROM cms_image_asset WHERE id=? AND state=\'ready\'',[$row['asset_id']])->fetch();
            if(!$asset)continue;
            $image=(new CmsImages($db,null,'blog'))->descriptor($asset,'review:'.$review['id'],$row['alttag'],$row['caption']);
        }else{$image=siteReviewLegacyImage($row['image'],$row['folder_name'] ?: 'images/reviews');if(!$image)continue;$image['alt']=$row['alttag'];$image['caption']=$row['caption'];}
        if($image['alt']==='')$image['alt']=$review['name'];$images[]=$image;
    }
    return $images;
}
