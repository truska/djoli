<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';
require __DIR__.'/../../../private/ContentSpacing.php';
require __DIR__.'/../controllers/simpleSection.php';
require __DIR__.'/../../../private/CmsImages.php';
$conn=DB::connection();
function paddingCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$source=DB::query('SELECT * FROM content WHERE id=121')->fetch();
$images=new CmsImages($conn);$snapshot=$images->snapshot(121);
$conn->beginTransaction();
try{
 $input=['title'=>$source['title'],'page'=>$source['page'],'layout'=>$source['layout'],'sort'=>$source['sort'],'layout_group'=>'content','padding-top'=>'23','padding-bottom'=>'41'];
 saveSimpleSection($conn,1,121,$input,hash('sha256',json_encode($source)));
 $saved=DB::query('SELECT * FROM content WHERE id=121')->fetch();
 paddingCheck(cmsContentSpacing($saved)===['top'=>23,'bottom'=>41],'Saved pixel values not applied');
 paddingCheck($saved['text']===$source['text']&&$images->snapshot(121)===$snapshot,'Spacing changed content or images');
 foreach(['-1','1001','2.5','invalid'] as $bad){$rejected=false;try{simpleSectionValues($conn,$saved,array_replace($input,['padding-top'=>$bad]));}catch(RuntimeException $e){$rejected=true;}paddingCheck($rejected,'Invalid padding accepted: '.$bad);}
 $zero=simpleSectionValues($conn,$saved,array_replace($input,['padding-top'=>'0','padding-bottom'=>'0']));paddingCheck($zero['padding-top']===0&&$zero['padding-bottom']===0,'Zero spacing rejected');
}finally{$conn->rollBack();}
paddingCheck(DB::query('SELECT * FROM content WHERE id=121')->fetch()===$source,'Spacing test did not roll back');
paddingCheck(cmsContentSpacing([])===['top'=>0,'bottom'=>0],'Missing spacing is not zero');
$baseURL='https://example.test';$rowpage=DB::query('SELECT * FROM pages WHERE id=1')->fetch();$segs=['welcome'];
ob_start();include __DIR__.'/../../includes/page-standard-stage.php';$html=ob_get_clean();
foreach([79,81,66,52,121,135] as $id){
 $section=DB::query('SELECT * FROM content WHERE id=?',[$id])->fetch();$padding=cmsContentSpacing($section);
 paddingCheck(str_contains($html,'data-content-id="'.$id.'" style="--content-padding-top:'.$padding['top'].'px;--content-padding-bottom:'.$padding['bottom'].'px;"'),'Section spacing wrapper missing: '.$id);
}
echo "PASS: whole-pixel save/validation, zero gap, preserved content/images, and shared spacing on content, Recent Blogs, scrolling and full banners. Changes rolled back.\n";
