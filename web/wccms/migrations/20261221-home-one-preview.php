<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
$apply=in_array('--apply',$argv,true);
$insert=static function(string $table,array $row)use($conn):int{
    unset($row['id'],$row['created'],$row['modified']);
    DB::run($conn,'INSERT INTO `'.$table.'` (`'.implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',array_fill(0,count($row),'?')).')',array_values($row));
    return (int)$conn->lastInsertId();
};
$conn->beginTransaction();
try{
    $existing=DB::query("SELECT id FROM pages WHERE slug='home-1' FOR UPDATE")->fetchColumn();
    if($existing){$conn->rollBack();echo json_encode(['page_id'=>(int)$existing,'slug'=>'home-1','status'=>'Already exists; no changes made']),PHP_EOL;exit;}
    $home=DB::query("SELECT * FROM pages WHERE slug='welcome' AND archived=0 FOR UPDATE")->fetch();
    if(!$home)throw new RuntimeException('Current homepage not found.');
    $sourceContent=DB::query("SELECT * FROM content WHERE page=? AND archived=0 ORDER BY sort,id",[$home['id']])->fetchAll();
    $sourceBanners=DB::query('SELECT * FROM banner WHERE page=? AND archived=0 ORDER BY sort,id',[$home['id']])->fetchAll();
    $layouts=[];
    foreach([
        ['content-story.php','Stories: alternating image and text','content',64],
        ['page-stories.php','Stories: creative page','page',65],
        ['content-blog-latest-four.php','Recent blogs: four cards','content',66],
    ] as [$url,$name,$type,$sort]){
        $id=DB::query('SELECT id FROM layout WHERE url=?',[$url])->fetchColumn();
        if(!$id)$id=$insert('layout',['url'=>$url,'name'=>$name,'type'=>$type,'sort'=>$sort,'showonweb'=>'Yes','blog_detail'=>0]);
        $layouts[$url]=(int)$id;
    }
    $page=$home;$page['slug']='home-1';$page['name']='Home 1';$page['title']='Home Page 1';$page['titletag']='DJ Oli — Home 1';
    $page['metadescription']=$home['metadescription'];
    $page['layout']=$layouts['page-stories.php'];$page['ishomepage']='No';$page['showincms']=1;$page['showonweb']='Yes';$page['pagesearch']='No';$page['googlesitemap']='No';$page['redirect']=null;
    $page['sort']=(int)DB::query('SELECT MAX(sort) FROM pages')->fetchColumn()+10;
    $pageId=$insert('pages',$page);$mapping=[];
    foreach($sourceContent as $source){
        $copy=$source;$copy['page']=$pageId;
        // Older rows contain an invalid empty enum; normalize only the copied field.
        if(($copy['mediatype'] ?? null)==='')$copy['mediatype']=null;
        $sourceUrl=DB::query('SELECT url FROM layout WHERE id=?',[$source['layout']])->fetchColumn();
        if($sourceUrl==='content-blog-home.php'){$copy['layout']=$layouts['content-blog-latest-four.php'];$copy['qtyrecords']=4;$copy['acrossgrid']=4;}
        elseif($sourceUrl==='content-standard.php')$copy['layout']=$layouts['content-story.php'];
        else throw new RuntimeException('Unexpected homepage layout: '.$sourceUrl);
        $newId=$insert('content',$copy);$mapping[$source['id']]=$newId;
        foreach(DB::query("SELECT * FROM gallery WHERE form_name='content' AND record_id=? AND archived=0 ORDER BY sort,id",[$source['id']])->fetchAll() as $gallery){$gallery['record_id']=$newId;$insert('gallery',$gallery);}
    }
    $banners=[];foreach($sourceBanners as $banner){$oldId=$banner['id'];$banner['page']=$pageId;$banners[$oldId]=$insert('banner',$banner);}
    $about=DB::query("SELECT * FROM menu WHERE title='About Us' AND submenu=0 AND archived=0 AND showonweb='Yes' LIMIT 1")->fetch();
    if(!$about)throw new RuntimeException('About Us menu not found.');
    $menu=DB::query('SELECT * FROM menu WHERE menu=? AND submenu>0 AND archived=0 ORDER BY submenu DESC,id DESC LIMIT 1',[$about['menu']])->fetch();
    $menu['title']='New home page 1';$menu['page']=$pageId;$menu['submenu']=(int)$menu['submenu']+10;$menu['sort']=$menu['submenu'];$menu['footercol']=0;$menu['showonweb']='Yes';$menu['isdropdown']='No';$menu['archived']=0;
    $menuId=$insert('menu',$menu);
    if(DB::query('SELECT * FROM pages WHERE id=?',[$home['id']])->fetch()!==$home)throw new RuntimeException('Original homepage changed');
    if(DB::query('SELECT * FROM content WHERE page=? AND archived=0 ORDER BY sort,id',[$home['id']])->fetchAll()!==$sourceContent)throw new RuntimeException('Original content changed');
    if(DB::query('SELECT * FROM banner WHERE page=? AND archived=0 ORDER BY sort,id',[$home['id']])->fetchAll()!==$sourceBanners)throw new RuntimeException('Original banners changed');
    $report=['applied'=>$apply,'page_id'=>$pageId,'slug'=>'home-1','layouts'=>$layouts,'content_copies'=>$mapping,'banner_copies'=>$banners,'menu_id'=>$menuId];
    if($apply)$conn->commit();else $conn->rollBack();
    echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),PHP_EOL;
}catch(Throwable $e){if($conn->inTransaction())$conn->rollBack();throw $e;}
