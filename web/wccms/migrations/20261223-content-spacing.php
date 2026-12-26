<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/db.php';
$db=DB::connection();$apply=in_array('--apply',$argv,true);
$ledger=__DIR__.'/../../../private/migration-backups/content-spacing-complete.json';
if(is_file($ledger)){echo "Content spacing already migrated. Saved CMS values left unchanged.\n";exit;}
$rows=DB::run($db,'SELECT c.*,l.url FROM content c LEFT JOIN layout l ON l.id=c.layout ORDER BY c.page,c.sort,c.id')->fetchAll();
$pages=array_column(DB::run($db,'SELECT id,slug FROM pages')->fetchAll(),null,'id');
// The old outer layout spacing is captured once, not used at render time.
$defaults=[
 'content-standard-stage.php'=>[0,32], 'content-standard.php'=>[0,30],
 'content-story.php'=>[12,28], 'content-banner-section.php'=>[0,32], 'content-banner-full.php'=>[0,0],
 'content-blog.php'=>[20,32], 'content-blog-home.php'=>[24,28],
 'content-blog-related.php'=>[24,32], 'content-blog-latest-four.php'=>[24,32],
 'content-reviews-home.php'=>[24,28], 'content-review.php'=>[20,36],
 'content-media-home.php'=>[0,30], 'content-recent-media.php'=>[0,30],
];
$values=[];$runs=[];
foreach($rows as $row){
 [$top,$bottom]=$defaults[$row['url']] ?? [0,0];
 if(in_array($row['url'],['content-media-home.php','content-recent-media.php'],true) && ($pages[$row['page']]['slug'] ?? '')==='my-mixes')[$top,$bottom]=[24,28];
 // These layouts previously applied the saved values themselves.
 $top+=(int)($row['padding-top'] ?? 0);$bottom+=(int)($row['padding-bottom'] ?? 0);
 $values[$row['id']]=['top'=>$top,'bottom'=>$bottom];
 if($row['archived'] || $row['showonweb']!=='Yes')continue;
 if(($pages[$row['page']]['slug'] ?? '')==='my-mixes' && $row['url']==='content-recent-media.php')continue;
 $runs[$row['page']][]=$row;
}
foreach($runs as $pageRows){
 $run=[];
 $finish=static function()use(&$run,&$values):void{
  if(!$run)return;
  $first=$run[0];$last=$run[count($run)-1];
  $values[$first['id']]['top']+=28;
  $values[$last['id']]['bottom']+=40;
  // The last Stage card previously had no bottom margin.
  if($last['url']==='content-standard-stage.php')$values[$last['id']]['bottom']-=32;
  $run=[];
 };
 foreach($pageRows as $row){if($row['url']==='content-banner-full.php'){$finish();continue;}$run[]=$row;}
 $finish();
}
if(!$apply){echo 'Plan: move layout gaps into '.count($values)." content records. Use --apply.\n";exit;}
$backup=__DIR__.'/../../../private/migration-backups/content-spacing-'.date('Ymd-His').'.json';
$before=array_map(static fn($row)=>array_intersect_key($row,array_flip(['id','page','layout','padding-top','padding-bottom'])),$rows);
if(file_put_contents($backup,json_encode($before,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))===false)throw new RuntimeException('Backup failed');chmod($backup,0600);
$db->beginTransaction();
try{
 foreach($values as $id=>$space)DB::run($db,'UPDATE content SET `padding-top`=?,`padding-bottom`=?,modified=modified WHERE id=?',[min(1000,max(0,$space['top'])),min(1000,max(0,$space['bottom'])),$id]);
 $db->commit();file_put_contents($ledger,json_encode(['backup'=>$backup,'records'=>count($values)],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($ledger,0600);
 echo count($values)." content records now have explicit CMS spacing values. Backup: $backup\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
