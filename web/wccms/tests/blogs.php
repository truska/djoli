<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('session.save_path','/tmp');require __DIR__.'/../../../private/bootstrap.php';require __DIR__.'/../../../private/CmsImages.php';require __DIR__.'/../controllers/simpleBlog.php';
function checkBlog($condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
function rejectBlog(callable $operation,string $message): void {$rejected=false;try{$operation();}catch(RuntimeException $e){$rejected=true;}checkBlog($rejected,$message);}
$root=sys_get_temp_dir().'/cms-blog-test-'.bin2hex(random_bytes(6)).'/';mkdir($root.'images/blog/lg',0775,true);mkdir($root.'images/blog/sm',0775,true);
$library=new CmsImages($conn,$root,'blog');$draft=str_repeat('d',48);$owner=str_repeat('e',64);
foreach(['photo.png','cover.png'] as $name){$im=imagecreatetruecolor(900,450);imagepng($im,$root.'images/blog/lg/'.$name);imagedestroy($im);$small=imagecreatetruecolor(100,50);imagepng($small,$root.'images/blog/'.$name);imagepng($small,$root.'images/blog/sm/'.$name);imagedestroy($small);}
try{
$conn->beginTransaction();
$input=['title'=>'Blog test '.bin2hex(random_bytes(4)),'name'=>'','slug'=>'','date'=>'2026-12-21','text'=>"<p>Ollie's <strong>blog</strong>.</p>",'text1'=>'<p>More text</p>','shorttext'=>'Summary','video'=>'https://vimeo.com/123456789','showonweb'=>'No'];
$id=saveBlog($conn,0,$input,'');$record=DB::query('SELECT * FROM blog WHERE id=?',[$id])->fetch();
checkBlog($record['showonweb']==='No' && $record['name']===$input['title'] && $record['video']==='123456789' && $record['slug']!=='','Creation or automatic fields failed');
DB::query('UPDATE blog SET keyword=?,category=?,embed=? WHERE id=?',['keep keyword','keep category','keep embed',$id]);$record=DB::query('SELECT * FROM blog WHERE id=?',[$id])->fetch();
$input=array_intersect_key($record,$input);$input['title']='Edited blog title';
saveBlog($conn,$id,$input,hash('sha256',json_encode($record)));$edited=DB::query('SELECT * FROM blog WHERE id=?',[$id])->fetch();
checkBlog($edited['slug']===$record['slug'] && $edited['keyword']==='keep keyword' && $edited['category']==='keep category' && $edited['embed']==='keep embed','Existing URL or unused fields changed');
rejectBlog(fn()=>saveBlog($conn,$id,$input,hash('sha256',json_encode($record))),'Stale blog accepted');
$bad=$input;$bad['date']='2026-02-30';rejectBlog(fn()=>saveBlog($conn,$id,$bad,hash('sha256',json_encode($edited))),'Invalid date accepted');
$bad=$input;$bad['title']=str_repeat('x',65);rejectBlog(fn()=>saveBlog($conn,$id,$bad,hash('sha256',json_encode($edited))),'Oversize title accepted');
$asset=$library->createAsset($root.'images/blog/lg/photo.png','photo.png','blog',$draft,$owner);
$contentLibrary=new CmsImages($conn,$root);
$foreign=[['id'=>'u:'.$asset['id'],'alt'=>'','caption'=>'','published'=>true]];
rejectBlog(fn()=>$contentLibrary->editorItems($foreign,$contentLibrary->snapshot(0),$draft,$owner),'Blog upload accepted as content image');
$snapshot=$library->snapshot($id);$manifest=[['id'=>'u:'.$asset['id'],'alt'=>'Photo description','caption'=>'Photo caption','published'=>true,'cover'=>true,'coverOnly'=>false]];
$library->apply($id,$id,$manifest,$snapshot['revision'],$draft,$owner);$saved=$library->snapshot($id);$items=$library->items($saved);
checkBlog(count($saved['rows'])===1 && $saved['rows'][0]['form_id']==='21' && $saved['rows'][0]['form_name']==='blog' && $items[0]['cover'],'Gallery record context or cover incorrect');
$original=DB::query('SELECT * FROM blog WHERE id=?',[$id])->fetch();
rejectBlog(fn()=>saveBlog($conn,$id,$input,hash('sha256',json_encode($original)),true),'Disabled blog copy accepted');
checkBlog(DB::query('SELECT * FROM blog WHERE id=?',[$id])->fetch()===$original,'Rejected copy modified original');
publishBlog($conn,$id,'Yes');checkBlog(DB::query('SELECT showonweb FROM blog WHERE id=?',[$id])->fetchColumn()==='Yes','Publish failed');publishBlog($conn,$id,'No');
$legacy=blankBlog();$legacy['title']='Legacy cover test';$legacy['name']='legacy';$legacy['slug']='legacy-test-'.bin2hex(random_bytes(4));$legacy['imagebanner']='cover.png';
$columns=array_keys($legacy);DB::query('INSERT INTO blog (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($legacy),'?')).')',array_values($legacy));$legacyId=(int)$conn->lastInsertId();
$legacySnapshot=$library->snapshot($legacyId);$legacyItems=$library->items($legacySnapshot);checkBlog(count($legacyItems)===1 && $legacyItems[0]['coverOnly'],'Legacy cover-only role lost');
$legacyManifest=array_map(static fn($item)=>array_intersect_key($item,array_flip(['id','alt','caption','published','cover','coverOnly'])),$legacyItems);
$legacyManifest[0]['caption']='Updated legacy cover';
$library->apply($legacyId,$legacyId,$legacyManifest,$legacySnapshot['revision'],$draft,$owner);$migrated=$library->snapshot($legacyId);$migratedAsset=$library->asset($migrated['rows'][0]['asset_id']);checkBlog((int)$migratedAsset['width']===900 && $migrated['banner']==='' && $migrated['rows'][0]['cover_only']==='1','Legacy cover migration failed or used low-resolution base file');
$conn->rollBack();echo "PASS: blog fields/create/save; stable URLs; unused-field preservation; date/length/stale validation; blog/content image isolation; covers; disabled copying; publication; full-resolution legacy cover migration. Database changes rolled back.\n";
}finally{if($conn->inTransaction())$conn->rollBack();$library->discardFiles();$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($iterator as $file){$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());}rmdir($root);}
