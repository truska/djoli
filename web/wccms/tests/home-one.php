<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
function checkHomeOne(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$home=DB::query("SELECT * FROM pages WHERE slug='welcome'")->fetch();$preview=DB::query("SELECT * FROM pages WHERE slug='home-1'")->fetch();
checkHomeOne($home && $preview && $home['id']!==$preview['id']&&$home['ishomepage']==='Yes'&&$preview['ishomepage']==='No','Homepage not independent');
$source=DB::query('SELECT * FROM content WHERE page=? AND archived=0 ORDER BY sort,id',[$home['id']])->fetchAll();
$copies=DB::query('SELECT * FROM content WHERE page=? AND archived=0 ORDER BY sort,id',[$preview['id']])->fetchAll();checkHomeOne(count($source)===4&&count($copies)===4,'Content copies missing');
$layouts=DB::query("SELECT * FROM layout WHERE url IN('content-story.php','page-stories.php','content-blog-latest-four.php')")->fetchAll();$layoutByUrl=[];foreach($layouts as $layout){$layoutByUrl[$layout['url']]=$layout;checkHomeOne($layout['showonweb']==='Yes'&&$layout['archived']==='0'&&$layout['blog_detail']==='0','Layout not CMS selectable');}
checkHomeOne($preview['layout']===$layoutByUrl['page-stories.php']['id']&&$layoutByUrl['page-stories.php']['type']==='page','Preview page layout not registered');
foreach($source as $i=>$old){
 $copy=$copies[$i];$expected=$old;unset($expected['id'],$expected['created'],$expected['modified']);$actual=$copy;unset($actual['id'],$actual['created'],$actual['modified']);$expected['page']=$preview['id'];
 $expected['layout']=$old['layout']==='21'?$layoutByUrl['content-blog-latest-four.php']['id']:$layoutByUrl['content-story.php']['id'];if($expected['mediatype']==='')$expected['mediatype']=null;
 checkHomeOne($actual===$expected&&$copy['id']!==$old['id'],'Copied story fields/text changed');
 $g=DB::query("SELECT * FROM gallery WHERE record_id=? AND form_name='content' AND archived=0 ORDER BY sort,id",[$old['id']])->fetchAll();$cg=DB::query("SELECT * FROM gallery WHERE record_id=? AND form_name='content' AND archived=0 ORDER BY sort,id",[$copy['id']])->fetchAll();checkHomeOne(count($g)===count($cg),'Gallery association copy count mismatch');
}
$banners=DB::query('SELECT * FROM banner WHERE page=? AND archived=0 ORDER BY sort,id',[$home['id']])->fetchAll();$copiedBanners=DB::query('SELECT * FROM banner WHERE page=? AND archived=0 ORDER BY sort,id',[$preview['id']])->fetchAll();checkHomeOne(count($banners)===4&&count($copiedBanners)===4,'Banner carousel copies missing');
foreach($banners as $i=>$banner){$copy=$copiedBanners[$i];checkHomeOne($banner['id']!==$copy['id'],'Banner association shared');unset($banner['id'],$banner['created'],$banner['modified']);unset($copy['id'],$copy['created'],$copy['modified']);$banner['page']=$preview['id'];checkHomeOne($banner===$copy,'Banner content changed');}
$baseURL='https://example.test';$rowcontent=$copies[0];ob_start();include __DIR__.'/../../includes/content-story.php';$one=ob_get_clean();checkHomeOne(str_contains($one,$source[0]['text'])&&!str_contains($one,'story-block-reverse'),'First story orientation/text wrong');
$rowcontent=$copies[1];ob_start();include __DIR__.'/../../includes/content-story.php';$two=ob_get_clean();checkHomeOne(str_contains($two,'story-block-reverse')&&str_contains($two,'https://player.vimeo.com/video/'.$source[1]['video']),'Second story video/orientation wrong');
$rowcontent=$copies[3];ob_start();include __DIR__.'/../../includes/content-blog-latest-four.php';$latest=ob_get_clean();$doc=new DOMDocument();@$doc->loadHTML('<meta charset="UTF-8">'.$latest);$xp=new DOMXPath($doc);checkHomeOne($xp->query('//article[contains(@class,"blog-index-card")]')->length===4,'Not four recent blogs');
$conn->beginTransaction();
try{
 $rowcontent=$copies[0];$seed=DB::query("SELECT * FROM gallery WHERE archived=0 LIMIT 1")->fetch();checkHomeOne((bool)$seed,'Need a gallery fixture');
 unset($seed['id'],$seed['created'],$seed['modified']);$seed['record_id']=$rowcontent['id'];$seed['form_id']=8;$seed['form_name']='content';$seed['image']=$copies[2]['image'];$seed['folder_name']='images/content/';$seed['asset_id']=null;$seed['showonweb']='Yes';$seed['archived']=0;
 DB::query('INSERT INTO gallery (`'.implode('`,`',array_keys($seed)).'`) VALUES ('.implode(',',array_fill(0,count($seed),'?')).')',array_values($seed));
 ob_start();include __DIR__.'/../../includes/content-story.php';$multi=ob_get_clean();$doc=new DOMDocument();@$doc->loadHTML($multi);$xp=new DOMXPath($doc);checkHomeOne($xp->query('//*[@data-zoom-id]')->length===2,'Multiple story images not supported');
 DB::query("UPDATE gallery SET archived=1 WHERE record_id=? AND form_name='content'",[$rowcontent['id']]);DB::query("UPDATE content SET image='' WHERE id=?",[$rowcontent['id']]);$rowcontent['image']='';
 ob_start();include __DIR__.'/../../includes/content-story.php';$textOnly=ob_get_clean();checkHomeOne(str_contains($textOnly,'story-block-text-only')&&!str_contains($textOnly,'class="story-media"'),'Text-only story creates empty media');
}finally{$conn->rollBack();}
checkHomeOne(DB::query('SELECT * FROM content WHERE page=? AND archived=0 ORDER BY sort,id',[$home['id']])->fetchAll()===$source,'Original homepage content changed');
checkHomeOne(DB::query('SELECT * FROM content WHERE page=? AND archived=0 ORDER BY sort,id',[$preview['id']])->fetchAll()===$copies,'Preview content changed by tests');
echo 'PASS: independent page/content/banner copies; CMS layouts; original text/video; alternating stories; single/multiple/no-image support; four recent blogs; original homepage unchanged. Fixture changes rolled back.'.PHP_EOL;
