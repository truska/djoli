<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../../../private/db.php';
require_once __DIR__.'/../../../private/CmsImages.php';
require_once __DIR__.'/../controllers/simpleSection.php';
$db=DB::connection();
if (!in_array('--apply',$argv,true)) { echo "Plan: refine existing layout.type groups, register image-banner sections, move active legacy banners into page sections. Use --apply.\n"; exit; }
$backup=__DIR__.'/../../../private/migration-backups/stacked-banners-'.date('Ymd-His').'.json';
$ledgerFile=__DIR__.'/../../../private/migration-backups/stacked-banner-sections.json';
$ledger=is_file($ledgerFile)?json_decode(file_get_contents($ledgerFile),true,512,JSON_THROW_ON_ERROR):[];
$before=['image_sizes'=>DB::run($db,"SELECT * FROM cms_image_size WHERE profile_id='content'")->fetchAll(),'layout'=>DB::run($db,'SELECT * FROM layout ORDER BY id')->fetchAll(),'banner'=>DB::run($db,'SELECT * FROM banner ORDER BY id')->fetchAll(),'content'=>DB::run($db,'SELECT id,page,layout,sort FROM content ORDER BY id')->fetchAll()];
if(file_put_contents($backup,json_encode($before,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))===false)throw new RuntimeException('Backup failed');chmod($backup,0600);
// Widen the existing discriminator; no additional grouping column.
$db->exec("ALTER TABLE layout MODIFY type ENUM('page','content','banner','fixed','admin','blog','blog-content','recent-blog','blog-list','media','review-list','review-content','form','old') NOT NULL DEFAULT 'content'");
$library=new CmsImages($db);$db->beginTransaction();
try {
 foreach (['xs'=>160,'xl'=>2400] as $size=>$width) DB::run($db,'INSERT INTO cms_image_size(profile_id,name,max_width,enabled) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE enabled=1',['content',$size,$width]);
 foreach ([
  'content-blog.php'=>['blog-content','Blog content'],
  'content-blog-home.php'=>['blog-list','Blog listing'],
  'content-blog-related.php'=>['recent-blog','Recent blogs: eight cards'],
  'content-blog-latest-four.php'=>['recent-blog','Recent blogs: four cards'],
  'content-blog-stage.php'=>['blog','Blog: The Stage'],
  'content-blog-detail.php'=>['blog','Blog: images and text (previous)'],
  'content-media-home.php'=>['media','Mix listing'],
  'content-recent-media.php'=>['media','Recent media'],
  'content-reviews-home.php'=>['review-list','Review listing'],
  'content-review.php'=>['review-content','Review content'],
  'content-contact.php'=>['form','Contact form'],
  'signup.php'=>['form','Mailing list signup'],
 ] as $url=>[$type,$name]) DB::run($db,'UPDATE layout SET type=?,name=? WHERE url=?',[$type,$name,$url]);
 DB::run($db,"UPDATE layout SET showonweb='No' WHERE url IN ('content-banner-home.php','banner-narrow.php','content-blog-detail.php')");
 $layout=(int)DB::run($db,"SELECT id FROM layout WHERE url='content-banner-section.php' AND archived=0 ORDER BY id LIMIT 1")->fetchColumn();
 if(!$layout){DB::run($db,"INSERT INTO layout(url,name,type,sort,showonweb,blog_detail) VALUES ('content-banner-section.php','Banner: full-width images','banner',71,'Yes',0)");$layout=(int)$db->lastInsertId();}
 DB::run($db,"UPDATE content SET layout=(SELECT id FROM layout WHERE url='content-blog-related.php' ORDER BY id LIMIT 1),modified=modified WHERE page<>18 AND layout=(SELECT id FROM layout WHERE url='content-blog-home.php' ORDER BY id LIMIT 1)");
 $moved=[];
 foreach(DB::run($db,"SELECT DISTINCT page FROM banner WHERE archived=0 AND showonweb='Yes' AND image<>'' ORDER BY page")->fetchAll(PDO::FETCH_COLUMN) as $page){
  if(isset($ledger[$page]))continue;
  $name='Page image banners';
  $existing=DB::run($db,'SELECT id FROM content WHERE page=? AND layout=? AND title=? AND archived=0',[$page,$layout,$name])->fetchColumn();
  if($existing){$ledger[$page]=(int)$existing;continue;}
  $rows=DB::run($db,"SELECT * FROM banner WHERE page=? AND archived=0 AND showonweb='Yes' AND image<>'' ORDER BY sort,id",[$page])->fetchAll();
  $record=blankSimpleSection((int)$page,(int)DB::run($db,'SELECT COALESCE(MAX(sort),0)+10 FROM content WHERE page=? AND archived=0',[$page])->fetchColumn(),'CMS migration');
  $record=array_replace($record,['title'=>$name,'heading'=>'','showheading'=>'No','layout'=>$layout,'showonweb'=>'Yes']);
  $section=insertSimpleSection($db,$record);$manifest=[];$draft=bin2hex(random_bytes(24));$owner=bin2hex(random_bytes(32));
  foreach($rows as $row){
   $source=realpath(__DIR__.'/../../filestore/images/content/'.$row['image']);$root=realpath(__DIR__.'/../../filestore/images/content');
   if(!$source || !str_starts_with($source,$root.DIRECTORY_SEPARATOR) || !is_file($source))throw new RuntimeException('Missing banner image '.$row['id']);
   $asset=$library->createAsset($source,$row['image'],'content',$draft,$owner);
   $manifest[]=['id'=>'u:'.$asset['id'],'alt'=>$row['title'] ?: 'DJ Oli banner image','caption'=>trim($row['title'].($row['subtitle']?' — '.$row['subtitle']:'')),'published'=>true];
  }
  $snapshot=$library->snapshot($section);$library->apply($section,$section,$manifest,$snapshot['revision'],$draft,$owner);$ledger[$page]=$section;$moved[]=['page'=>(int)$page,'section'=>$section,'images'=>count($manifest)];
 }
 DB::run($db,"UPDATE layout SET type='old',showonweb='No' WHERE url IN ('page-home.php','page-content.php','page-stories.php','page-calendar.php','page-event.php','page-product.php','page-product-detail.php','content-faq.php','content-home.php','page-news.php','content-policy.php','content-banner-home.php','banner-narrow.php','content-blog-detail.php')");
 $db->commit();$library->retainFiles();
 if(file_put_contents($ledgerFile,json_encode($ledger,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Could not record migration completion');chmod($ledgerFile,0600);echo json_encode(['banner_layout'=>$layout,'moved'=>$moved,'backup'=>$backup],JSON_PRETTY_PRINT),"\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();$library->discardFiles();throw $e;}
