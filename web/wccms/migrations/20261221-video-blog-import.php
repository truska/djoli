<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../../private/VideoBlogMigration.php';
$apply=in_array('--apply',$argv,true);
if($apply){$conn->exec(file_get_contents(__DIR__.'/20261221-video-blog-import.sql'));$root=null;}
else{if(!$conn->query("SHOW TABLES LIKE 'cms_video_blog_import'")->fetchColumn())$conn->exec(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TEMPORARY TABLE IF NOT EXISTS',file_get_contents(__DIR__.'/20261221-video-blog-import.sql')));$root=sys_get_temp_dir().'/video-blog-preview-'.bin2hex(random_bytes(6)).'/';mkdir($root,0775,true);}
$migration=new VideoBlogMigration($conn,$root);
try{
    $conn->beginTransaction();$report=$migration->run();
    if($apply){$conn->commit();$migration->retainFiles();}else{$conn->rollBack();$migration->discardFiles();}
    echo json_encode(['applied'=>$apply,'records'=>$report],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),PHP_EOL;
}catch(Throwable $e){if($conn->inTransaction())$conn->rollBack();$migration->discardFiles();throw $e;}
finally{if($root && is_dir($root)){$files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($files as $file){$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());}rmdir($root);}}
