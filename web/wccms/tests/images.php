<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('session.save_path','/tmp');
require __DIR__.'/../../../private/bootstrap.php';
require __DIR__.'/../../../private/CmsImages.php';
require __DIR__.'/../controllers/simpleSection.php';
function checkImage($condition,string $message): void { if(!$condition)throw new RuntimeException($message); }
function rejectImage(callable $operation,string $message): void { $rejected=false;try{$operation();}catch(RuntimeException $e){$rejected=true;}checkImage($rejected,$message); }
$root=sys_get_temp_dir().'/cms-image-test-'.bin2hex(random_bytes(6)).'/';
mkdir($root.'images/content',0775,true);
$library=new CmsImages($conn,$root);
$png=imagecreatetruecolor(1200,600);imagealphablending($png,false);imagesavealpha($png,true);imagefill($png,0,0,imagecolorallocatealpha($png,0,0,0,127));imagefilledrectangle($png,100,100,300,300,imagecolorallocatealpha($png,255,0,0,0));imagepng($png,$root.'images/content/legacy.png');imagedestroy($png);
$draft=str_repeat('a',48);$owner=str_repeat('b',64);
try{
    $conn->beginTransaction();
    DB::query("INSERT INTO cms_image_size(profile_id,name,max_width,enabled) VALUES ('content','test_disabled',300,0) ON DUPLICATE KEY UPDATE enabled=0");
    $expectedSizes=array_column($library->profile()['sizes'],'name');
    $asset=$library->createAsset($root.'images/content/legacy.png','test.png','content',$draft,$owner);
    $variants=$library->variants($asset);
    checkImage(!isset($variants['test_disabled']) && count($variants)===count($expectedSizes) && !array_diff($expectedSizes,array_keys($variants)),'Configured or disabled sizes were generated incorrectly');
    checkImage((int)$variants['md']['width']===800 && (int)$variants['md']['height']===400,'Proportions incorrect');
    checkImage((int)$variants['lg']['width']===1200,'Image was enlarged');
    checkImage(file_get_contents($root.$asset['original_path'])===file_get_contents($root.'images/content/legacy.png'),'Original changed');
    $webp=imagecreatefromwebp($root.$variants['sm']['path']);checkImage((imagecolorat($webp,0,0)>>24)===127,'Transparency lost');imagedestroy($webp);
    $tiny=imagecreatetruecolor(20,10);imagepng($tiny,$root.'tiny.png');imagedestroy($tiny);
    $small=$library->createAsset($root.'tiny.png','tiny.png','content',$draft,$owner);
    checkImage(count(array_unique(array_column($library->variants($small),'path')))===1,'Duplicate identical sizes were stored');
    $jpg=imagecreatetruecolor(80,40);imagejpeg($jpg,$root.'rotate.jpg');imagedestroy($jpg);
    $bytes=file_get_contents($root.'rotate.jpg');$exif="Exif\0\0II".pack('v',42).pack('V',8).pack('v',1).pack('v',0x112).pack('v',3).pack('V',1).pack('v',6)."\0\0".pack('V',0);
    file_put_contents($root.'rotate.jpg',substr($bytes,0,2)."\xff\xe1".pack('n',strlen($exif)+2).$exif.substr($bytes,2));
    $rotated=$library->createAsset($root.'rotate.jpg','rotate.jpg','content',$draft,$owner);
    checkImage((int)$rotated['width']===40 && (int)$rotated['height']===80,'EXIF rotation failed');
    file_put_contents($root.'bad.jpg','not an image');rejectImage(fn()=>$library->createAsset($root.'bad.jpg','bad.jpg','content',$draft,$owner),'Invalid file accepted');
    $gif=imagecreatetruecolor(5,5);imagegif($gif,$root.'still.gif');imagedestroy($gif);$gifData=file_get_contents($root.'still.gif');$offset=13+3*(1<<((ord($gifData[10])&7)+1));file_put_contents($root.'animated.gif',substr($gifData,0,$offset).substr($gifData,$offset,-1).substr($gifData,$offset));
    rejectImage(fn()=>$library->createAsset($root.'animated.gif','animated.gif','content',$draft,$owner),'Animated GIF silently flattened');
    $blank=blankSimpleSection(2,2147483000,'image-test');$blank['image']='legacy.png';$id=insertSimpleSection($conn,$blank);
    $snapshot=$library->snapshot($id);
    // Unchanged legacy selections must save without writable image output folders.
    $filesBefore=glob($root.'images/content/originals/*');
    chmod($root.'images/content/originals',0500);
    $unchanged=array_map(static fn($item)=>array_intersect_key($item,array_flip(['id','alt','caption','published'])),$library->items($snapshot));
    $library->apply($id,$id,$unchanged,$snapshot['revision'],$draft,$owner);
    checkImage($library->snapshot($id)===$snapshot,'Unchanged image selection rewrote legacy data');
    checkImage(glob($root.'images/content/originals/*')===$filesBefore,'Text-only save wrote an image');
    chmod($root.'images/content/originals',0775);
    $legacy=[['id'=>'legacy','alt'=>'A red square','caption'=>'Example','published'=>true]];
    $library->apply($id,$id,$legacy,$snapshot['revision'],$draft,$owner);
    $saved=$library->snapshot($id);
    checkImage($saved['legacy']==='' && count($saved['rows'])===1 && $saved['rows'][0]['asset_id'],'Legacy image not migrated to gallery');
    $manifest=[['id'=>'u:'.$asset['id'],'alt'=>'Uploaded','caption'=>'','published'=>true],['id'=>'g:'.$saved['rows'][0]['id'],'alt'=>'Existing','caption'=>'Changed','published'=>false]];
    rejectImage(fn()=>$library->apply($id,$id,$manifest,$saved['revision'],$draft,str_repeat('c',64)),'Foreign upload accepted');
    $library->apply($id,$id,$manifest,$saved['revision'],$draft,$owner);
    $ordered=$library->snapshot($id);$items=$library->items($ordered);
    checkImage($items[0]['alt']==='Uploaded' && $items[1]['caption']==='Changed' && !$items[1]['published'],'Ordering or metadata incorrect');
    rejectImage(fn()=>$library->apply($id,$id,[],$saved['revision'],$draft,$owner),'Stale image change accepted');
    $source=DB::query('SELECT * FROM content WHERE id=?',[$id])->fetch();$input=array_map(static fn($v)=>(string)$v,array_intersect_key($source,array_flip(array_merge(simpleSectionFields($source),['page','layout','sort']))));
    $copy=copySimpleSection($conn,2,$id,$input,hash('sha256',json_encode($source)));
    $copyManifest=array_map(static fn($i)=>array_intersect_key($i,array_flip(['id','alt','caption','published'])),$items);
    $library->apply($id,$copy['id'],$copyManifest,$ordered['revision'],$draft,$owner);
    checkImage($library->snapshot($id)===$ordered,'Copy changed original image list');
    $copySnapshot=$library->snapshot($copy['id']);$library->apply($copy['id'],$copy['id'],[],$copySnapshot['revision'],$draft,$owner);
    checkImage($library->snapshot($id)===$ordered && is_file($root.$asset['original_path']),'Removing copied image damaged original');
    $conn->rollBack();
    echo "PASS: original preservation; configured sizes; proportions; no enlargement; transparent WebP; duplicate-size reuse; EXIF rotation; invalid/animated rejection; legacy migration; upload ownership; ordering/metadata/publication; stale edits; independent copies/removal. All records rolled back.\n";
}finally{
    if($conn->inTransaction())$conn->rollBack();$library->discardFiles();
    $files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($files as $file){$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());}rmdir($root);
}
