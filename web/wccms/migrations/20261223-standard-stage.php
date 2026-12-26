<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../../../private/db.php';
$conn=DB::connection(); $apply=in_array('--apply',$argv,true);
$conn->beginTransaction();
try {
    $before=DB::query('SELECT * FROM content WHERE page IN (1,2) ORDER BY id')->fetchAll();
    $layouts=[];
    foreach ([['page-standard-stage.php','Standard page: The Stage','page'],['content-standard-stage.php','Standard section: The Stage','content']] as [$url,$name,$type]) {
        $id=DB::query('SELECT id FROM layout WHERE url=? AND archived=0',[$url])->fetchColumn();
        if (!$id) { DB::query("INSERT INTO layout (url,name,type,sort,showonweb,blog_detail) VALUES (?,?,?,70,'Yes',0)",[$url,$name,$type]); $id=$conn->lastInsertId(); }
        $layouts[$url]=(int)$id;
    }
    $pages=DB::query("SELECT id,slug,layout FROM pages WHERE slug IN ('welcome','about-djoil') AND archived=0 FOR UPDATE")->fetchAll();
    if(count($pages)!==2)throw new RuntimeException('Home and About pages must both exist.');
    foreach($pages as $page) {
        if(!in_array((int)$page['layout'],[2,$layouts['page-standard-stage.php']],true))throw new RuntimeException('Unexpected existing page layout.');
        DB::query('UPDATE pages SET layout=? WHERE id=?',[$layouts['page-standard-stage.php'],$page['id']]);
    }
    if(DB::query('SELECT * FROM content WHERE page IN (1,2) ORDER BY id')->fetchAll()!==$before)throw new RuntimeException('Section records changed.');
    if($apply)$conn->commit();else $conn->rollBack();
    echo json_encode(['applied'=>$apply,'layouts'=>$layouts,'pages'=>$pages,'content'=>'Existing records preserved'],JSON_PRETTY_PRINT),PHP_EOL;
} catch(Throwable $error) {if($conn->inTransaction())$conn->rollBack();throw $error;}
