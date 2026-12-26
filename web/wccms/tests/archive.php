<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';require __DIR__.'/../controllers/simpleArchive.php';
function archiveCheck(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$db=DB::connection();$before=[];
foreach(cmsArchiveKinds() as $kind=>$config){$condition=$kind==='mix'?" AND mediatype='musicmix'":'';$before[$kind]=DB::run($db,'SELECT * FROM `'.$config['table'].'` WHERE archived=0'.$condition.' ORDER BY id LIMIT 1')->fetch();archiveCheck((bool)$before[$kind],'Missing fixture '.$kind);}
$galleryCount=DB::query('SELECT COUNT(*) FROM gallery')->fetchColumn();$db->beginTransaction();
try{
    foreach($before as $kind=>$row){
        $config=cmsArchiveKinds()[$kind];$id=(int)$row['id'];$revision=cmsArchiveRevision($row);
        try{cmsArchiveRecord($db,$kind,$id,'stale');throw new LogicException('Stale archive accepted');}catch(RuntimeException $expected){}
        cmsArchiveRecord($db,$kind,$id,$revision);
        $archived=DB::run($db,'SELECT * FROM `'.$config['table'].'` WHERE id=?',[$id])->fetch();
        archiveCheck($archived['archived']==='1' && $archived['showonweb']==='No','Archive flags incorrect '.$kind);
        if($kind==='announcement')archiveCheck($archived['status']==='hide','Announcement not hidden');
        foreach($row as $key=>$value)if(!in_array($key,['archived','showonweb','modified','status'],true))archiveCheck($archived[$key]===$value,'Content changed '.$kind.' '.$key);
        archiveCheck(!DB::run($db,'SELECT id FROM `'.$config['table'].'` WHERE id=? AND archived=0',[$id])->fetch(),'Archived item still in normal query');
        try{cmsArchiveRecord($db,$kind,$id,$revision);throw new LogicException('Archived item accepted twice');}catch(RuntimeException $expected){}
    }
    $super=DB::run($db,"SELECT * FROM announcement WHERE announcement_type='super' AND archived=0 ORDER BY id LIMIT 1")->fetch();
    if($super){cmsArchiveRecord($db,'announcement',(int)$super['id'],cmsArchiveRevision($super));$actual=DB::run($db,'SELECT * FROM announcement WHERE id=?',[$super['id']])->fetch();archiveCheck($actual['archived']==='1' && $actual['showonweb']==='No' && $actual['status']==='hide','Super announcement archive failed');}
    $dropdown=DB::run($db,'SELECT m.* FROM menu m WHERE m.archived=0 AND m.submenu=0 AND EXISTS(SELECT 1 FROM menu child WHERE child.menu=m.menu AND child.submenu>0 AND child.archived=0) ORDER BY m.id LIMIT 1')->fetch();
    if($dropdown){$childPages=DB::run($db,'SELECT p.* FROM pages p JOIN menu child ON child.page=p.id WHERE child.menu=? AND child.submenu>0',[$dropdown['menu']])->fetchAll();cmsArchiveRecord($db,'menu',(int)$dropdown['id'],cmsArchiveRevision($dropdown));archiveCheck((int)DB::run($db,'SELECT COUNT(*) FROM menu WHERE menu=? AND archived=0',[$dropdown['menu']])->fetchColumn()===0,'Dropdown left orphaned links');foreach($childPages as $page)archiveCheck(DB::run($db,'SELECT * FROM pages WHERE id=?',[$page['id']])->fetch()===$page,'Archiving menu changed its page');}
    archiveCheck(DB::query('SELECT COUNT(*) FROM gallery')->fetchColumn()===$galleryCount,'Images were deleted');
    archiveCheck(!cmsArchiveCan($db,['level'=>-1],'blog'),'Unauthorized role allowed');
    archiveCheck(!cmsArchiveCan($db,['level'=>999],'untrusted_table'),'Unknown kind allowed');
    archiveCheck(cmsArchiveReturn('https://example.com/evil')==='dashboard.php','External return allowed');
    archiveCheck(cmsArchiveReturn('simple-blogs.php?p=2&q=test&unexpected=x')==='simple-blogs.php?p=2&q=test','List state not preserved safely');
}finally{$db->rollBack();}
foreach($before as $kind=>$row)archiveCheck(DB::run($db,'SELECT * FROM `'.cmsArchiveKinds()[$kind]['table'].'` WHERE id=?',[$row['id']])->fetch()===$row,'Test failed to roll back '.$kind);
echo "PASS: all archive kinds unpublish and disappear from active queries; content/images retained, stale/double archives and unauthorized kinds rejected, safe return URLs. Changes rolled back.\n";
