<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../../../private/db.php';
require_once __DIR__.'/../../../private/CmsImages.php';
require_once __DIR__.'/../controllers/simpleSection.php';
$db=DB::connection();
if(!in_array('--apply',$argv,true)){echo "Plan: register Full Banner, rename Scrolling Banner and add a Will comparison section below the existing homepage banner. Use --apply.\n";exit;}
$ledgerFile=__DIR__.'/../../../private/migration-backups/full-banner-comparison.json';
$ledger=is_file($ledgerFile)?json_decode(file_get_contents($ledgerFile),true,512,JSON_THROW_ON_ERROR):null;
$source=DB::run($db,'SELECT * FROM content WHERE id=? AND page=? AND archived=0',[121,1])->fetch();
if(!$source)throw new RuntimeException('Original homepage banner unavailable');
$library=new CmsImages($db);$snapshot=$library->snapshot(121);
$backup=__DIR__.'/../../../private/migration-backups/full-banner-'.date('Ymd-His').'.json';
if(file_put_contents($backup,json_encode(['source'=>$source,'images'=>$snapshot,'layouts'=>DB::run($db,"SELECT * FROM layout WHERE type='banner'")->fetchAll()],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))===false)throw new RuntimeException('Backup failed');chmod($backup,0600);
$db->beginTransaction();
try{
 DB::run($db,"UPDATE layout SET name='Scrolling Banner' WHERE url='content-banner-section.php'");
 $layout=(int)DB::run($db,"SELECT id FROM layout WHERE url='content-banner-full.php' AND archived=0 ORDER BY id LIMIT 1")->fetchColumn();
 if(!$layout){DB::run($db,"INSERT INTO layout(url,name,type,sort,showonweb,blog_detail) VALUES ('content-banner-full.php','Full Banner','banner',72,'Yes',0)");$layout=(int)$db->lastInsertId();}
 $id=$ledger['section'] ?? null;
 if(!$id){
  $items=$library->items($snapshot);$will=null;
  foreach($items as $item)if($item['published'] && (stripos($item['filename'],'will-cunningham')!==false || stripos($item['alt'],'Will')!==false)){$will=$item;break;}
  if(!$will)throw new RuntimeException('The published Will banner image was not found');
  $next=(int)DB::run($db,'SELECT MIN(sort) FROM content WHERE page=? AND archived=0 AND sort>?',[1,$source['sort']])->fetchColumn();
  $sort=$next && $next>(int)$source['sort']+1?(int)$source['sort']+1:(int)$source['sort']+10;
  if($next && $next<=$sort)DB::run($db,'UPDATE content SET sort=sort+10,modified=modified WHERE page=? AND archived=0 AND sort>?',[1,$source['sort']]);
  $record=array_replace($source,['title'=>'Will banner - Full','layout'=>$layout,'sort'=>$sort,'showonweb'=>'Yes','image'=>'','padding-top'=>0,'padding-bottom'=>0]);
  $id=insertSimpleSection($db,$record);
  $manifest=[['id'=>$will['id'],'alt'=>$will['alt'],'caption'=>$will['caption'],'published'=>true]];
  $library->apply(121,$id,$manifest,$snapshot['revision'],bin2hex(random_bytes(24)),bin2hex(random_bytes(32)));
 }
 $db->commit();$library->retainFiles();
 file_put_contents($ledgerFile,json_encode(['section'=>(int)$id,'layout'=>$layout],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX);chmod($ledgerFile,0600);
 echo json_encode(['layout'=>$layout,'comparison_section'=>(int)$id,'below_section'=>121,'backup'=>$backup],JSON_PRETTY_PRINT),"\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();$library->discardFiles();throw $e;}
