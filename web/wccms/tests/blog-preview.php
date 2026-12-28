<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../../../private/db.php';
require_once __DIR__.'/../../../private/CmsAccess.php';
require_once __DIR__.'/../../../private/CmsPreview.php';
require_once __DIR__.'/../../includes/functions.php';
$db=DB::connection();
function previewCheck(bool $pass, string $message): void { if (!$pass) throw new RuntimeException($message); }
function previewDenied(callable $action): void {
    $denied=false; try { $action(); } catch (RuntimeException $e) { $denied=true; }
    previewCheck($denied,'Unauthorised preview was allowed.');
}
$db->beginTransaction();
try {
    $account=DB::run($db,"SELECT username,userrole FROM cms_adminlogin WHERE userrole='Admin' AND archived=0 LIMIT 1")->fetch();
    previewCheck((bool)$account,'An active admin is needed for this check.');
    DB::run($db,"INSERT INTO cms_dashboard_access(role_name,feature,allowed) VALUES('Admin','blogs',1) ON DUPLICATE KEY UPDATE allowed=1");
    $posts=DB::run($db,'SELECT * FROM blog WHERE archived=0 ORDER BY id LIMIT 2')->fetchAll();
    previewCheck(count($posts)===2,'Two blogs are needed for this check.');
    [$first,$second]=$posts; $id=(int)$first['id']; $other=(int)$second['id'];
    DB::run($db,"UPDATE blog SET showonweb='No',title='Private preview fixture',text='<p>Draft preview secret fixture</p>' WHERE id IN (?,?)",[$id,$other]);
    previewCheck(CmsPreview::record($db,'blog',$id)===null,'Draft available outside preview.');
    previewDenied(fn()=>CmsPreview::open($db,null,'blog',$id));
    previewDenied(fn()=>CmsPreview::open($db,'nobody@example.invalid','blog',$id));
    previewDenied(fn()=>CmsPreview::open($db,$account['username'],'../../private',$id));
    $target=CmsPreview::open($db,$account['username'],'blog',$id);
    previewCheck(str_starts_with($target['route'],'dj-oli-blog/'.$id.'/'),'Wrong preview route.');
    previewCheck(CmsPreview::record($db,'blog',$id)['showonweb']==='No','Preview changed publication.');
    previewCheck(CmsPreview::record($db,'blog',$other)===null,'Preview exposed an unrelated draft.');
    $render=static function(string $file) use($db,$id): string {
        $conn=$db; $segs=['dj-oli-blog',(string)$id,'preview']; $baseURL='';
        ob_start(); include __DIR__.'/../../includes/'.$file; return ob_get_clean();
    };
    foreach(['content-blog.php','content-blog-detail.php','content-blog-stage.php'] as $file) {
        previewCheck(str_contains($render($file),'Draft preview secret fixture'),'Draft not rendered in '.$file);
    }
    DB::run($db,"UPDATE cms_dashboard_access SET allowed=0 WHERE role_name='Admin' AND feature='blogs'");
    previewDenied(fn()=>CmsPreview::open($db,$account['username'],'blog',$id));
    previewCheck(!CmsPreview::active(),'Denied request retained preview scope.');
    DB::run($db,"UPDATE cms_dashboard_access SET allowed=1 WHERE role_name='Admin' AND feature='blogs'");
    DB::run($db,'UPDATE cms_adminlogin SET archived=1 WHERE username=?',[$account['username']]);
    previewDenied(fn()=>CmsPreview::open($db,$account['username'],'blog',$id));
    DB::run($db,'UPDATE cms_adminlogin SET archived=0 WHERE username=?',[$account['username']]);
    DB::run($db,'UPDATE blog SET archived=1 WHERE id=?',[$id]);
    previewCheck(CmsPreview::open($db,$account['username'],'blog',$id)===null,'Archived post previewed.');
    previewCheck(CmsPreview::open($db,$account['username'],'blog',0)===null,'Invalid target previewed.');
    previewCheck(CmsPreview::open($db,$account['username'],'blog',2147483647)===null,'Missing target previewed.');
    previewCheck(!str_contains($render('content-blog-stage.php'),'Draft preview secret fixture'),'Draft leaked into normal rendering.');
    echo "PASS: authenticated scoped draft previews in all blog layouts, unrelated drafts protected, public access denied, revoked permissions and disabled accounts denied, invalid/archived targets rejected. Fixtures rolled back.\n";
} finally { $db->rollBack(); }
