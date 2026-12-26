<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../../private/VideoBlogMigration.php';
require_once __DIR__.'/../../../private/PublicBlogIndex.php';
function checkVideoImport(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
if(!$conn->query("SHOW TABLES LIKE 'cms_video_blog_import'")->fetchColumn())$conn->exec(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TEMPORARY TABLE IF NOT EXISTS',file_get_contents(__DIR__.'/../migrations/20261221-video-blog-import.sql')));
$root=sys_get_temp_dir().'/video-blog-test-'.bin2hex(random_bytes(6)).'/';mkdir($root,0775,true);$migration=new VideoBlogMigration($conn,$root);
$feeds=DB::query('SELECT * FROM feeds ORDER BY id')->fetchAll();$oldBlogs=DB::query('SELECT * FROM blog ORDER BY id')->fetchAll();
checkVideoImport(VideoBlogMigration::vimeoCode(['mediasource'=>'vimeo','mediaref'=>'173328367/553f281868'])==='173328367?h=553f281868','Vimeo privacy hash lost');
checkVideoImport(VideoBlogMigration::vimeoCode(['mediasource'=>'beathubz','mediaref'=>'13996'])===null,'Unsupported provider guessed');
try{
 $conn->beginTransaction();$report=$migration->run();$count=(int)DB::query('SELECT COUNT(*) FROM blog')->fetchColumn();$assets=(int)DB::query('SELECT COUNT(*) FROM cms_image_asset')->fetchColumn();
 checkVideoImport(count($report)===8,'Expected eight active video records');
 foreach($report as $entry){
  $source=DB::query('SELECT * FROM feeds WHERE id=?',[$entry['feed_id']])->fetch();$blog=DB::query('SELECT * FROM blog WHERE id=?',[$entry['blog_id']])->fetch();
  checkVideoImport($source['date']===$blog['date'],'Original video date not retained');checkVideoImport((int)$blog['layout']===32,'New layout not selected');
  $expected=VideoBlogMigration::vimeoCode($source);
  checkVideoImport(($blog['video'] ?: null)===$expected,'Video reference not retained');
  checkVideoImport($blog['showonweb']===($expected?$source['showonweb']:'No'),'Publication status changed');
  checkVideoImport(str_contains($blog['text'],'I love making films'),'Existing introduction not carried over');
  $audit=DB::query('SELECT * FROM cms_video_blog_import WHERE feed_id=?',[$source['id']])->fetch();checkVideoImport(json_decode($audit['source_json'],true)['feed']===$source,'Original source snapshot missing');
  $path=VideoBlogMigration::artworkPath($source['image']);
  if($path){
   $gallery=DB::query("SELECT * FROM gallery WHERE record_id=? AND form_name='blog' AND archived=0",[$blog['id']])->fetchAll();checkVideoImport(count($gallery)===1 && (int)$gallery[0]['is_cover']===1 && (int)$gallery[0]['cover_only']===0,'Cover/gallery attachment wrong');
   $asset=DB::query('SELECT * FROM cms_image_asset WHERE id=?',[$gallery[0]['asset_id']])->fetch();checkVideoImport($asset['profile_id']==='blog'&&$asset['state']==='ready','Wrong image profile/state');
   $original=$root.$asset['original_path'];if(!is_file($original))$original=__DIR__.'/../../filestore/'.$asset['original_path'];
   checkVideoImport(is_file($original)&&hash_file('sha256',$path)===hash_file('sha256',$original),'Artwork original changed or lost');
   $size=getimagesize($path);checkVideoImport((int)$asset['width']===$size[0]&&(int)$asset['height']===$size[1],'Small legacy thumbnail chosen over larger image');
  }
 }
 $again=$migration->run();checkVideoImport(count($again)===8 && !array_filter($again,static fn($row)=>$row['outcome']!=='already imported'),'Rerun not idempotent');
 checkVideoImport((int)DB::query('SELECT COUNT(*) FROM blog')->fetchColumn()===$count && (int)DB::query('SELECT COUNT(*) FROM cms_image_asset')->fetchColumn()===$assets,'Rerun duplicates blogs/assets');
 checkVideoImport(DB::query('SELECT * FROM feeds ORDER BY id')->fetchAll()===$feeds,'Original feeds changed');
 foreach($oldBlogs as $old)checkVideoImport(DB::query('SELECT * FROM blog WHERE id=?',[$old['id']])->fetch()===$old,'Existing blog modified');
 $index=publicBlogIndexState($conn,[]);$previous='9999-12-31';$listed=[];
 for($p=1;$p<=$index['pages'];$p++)foreach(publicBlogIndexState($conn,['blog_page'=>$p])['posts'] as $post){checkVideoImport($post['date']<=$previous,'Public blogs not in date order');$previous=$post['date'];$listed[]=(int)$post['id'];}
 foreach($report as $entry){$blog=DB::query('SELECT showonweb FROM blog WHERE id=?',[$entry['blog_id']])->fetchColumn();checkVideoImport(in_array($entry['blog_id'],$listed,true)===($blog==='Yes'),'Blog publication/index mismatch');}
 echo 'PASS: eight active videos; original dates and publication; Vimeo privacy hashes; unsupported source retained as draft; largest artwork migrated to cover/gallery; source snapshots; no feed/existing-blog changes; repeat-safe imports; chronological public listing. Rolled back.'.PHP_EOL;
}finally{if($conn->inTransaction())$conn->rollBack();$migration->discardFiles();$files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($files as $file){$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());}rmdir($root);}
