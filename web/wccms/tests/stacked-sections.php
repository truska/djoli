<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';
require __DIR__.'/../controllers/simpleSection.php';
require __DIR__.'/../../../private/BlogLayouts.php';
require __DIR__.'/../../../private/CmsImages.php';
$conn=DB::connection();$baseURL='https://example.test';
function stackCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function stackReject(callable $operation):void{try{$operation();}catch(RuntimeException $e){return;}throw new RuntimeException('Unsuitable layout accepted');}
$groups=cmsSectionLayoutGroups($conn);
stackCheck(!array_diff([8,43,49,50],array_map('intval',array_column($groups['content']['layouts'],'id'))),'Content layouts do not include the supported designs');
stackCheck(array_column(cmsBlogDetailLayouts($conn),'id')===['32'],'Retired blog layouts still offered');
foreach($groups as $group)foreach($group['layouts'] as $layout)stackCheck($layout['type']!=='old' && $layout['type']!=='blog','Retired/article layout exposed as a section');
$source=DB::run($conn,'SELECT * FROM content WHERE id=121')->fetch();
$images=new CmsImages($conn);$snapshot=$images->snapshot(121);$items=$images->items($snapshot);
stackCheck(count($items)===4,'Migrated banner images missing');
foreach($items as $item)stackCheck(!array_diff(['xs','sm','md','lg','xl'],array_keys($item['variants'])),'A banner size is missing');
$conn->beginTransaction();
try{
 DB::run($conn,'UPDATE content SET text=? WHERE id=121',['<p>Keep this stored text when changing layouts.</p>']);
 $section=DB::run($conn,'SELECT * FROM content WHERE id=121')->fetch();
 stackCheck(simpleSectionFields($section)===['title'],'Banner requires text fields');
 $input=['title'=>'Banner test','page'=>'1','sort'=>$section['sort'],'layout'=>'50','layout_group'=>'content'];
 saveSimpleSection($conn,1,121,$input,hash('sha256',json_encode($section)));
 $saved=DB::run($conn,'SELECT * FROM content WHERE id=121')->fetch();
 stackCheck($saved['text']===$section['text'],'Image-only save erased stored text');
 stackCheck($images->snapshot(121)===$snapshot,'Editing banner metadata changed its images');
 stackReject(fn()=>simpleSectionValues($conn,$saved,array_replace($input,['layout'=>'32'])));
 stackReject(fn()=>simpleSectionValues($conn,$saved,array_replace($input,['layout'=>'20'])));
 stackReject(fn()=>simpleSectionValues($conn,$saved,array_replace($input,['layout_group'=>'recent-blog'])));
 $input['layout']='49';saveSimpleSection($conn,1,121,$input,hash('sha256',json_encode($saved)));
 $changed=DB::run($conn,'SELECT * FROM content WHERE id=121')->fetch();
 stackCheck($changed['text']===$section['text'] && in_array('text',simpleSectionFields($changed),true),'Changing to content lost text or editing fields');
 foreach([[5,'Before blog marker'],[30,'After blog marker']] as [$sort,$marker]){
  $record=blankSimpleSection(8,$sort,'test');$record=array_replace($record,['title'=>$marker,'heading'=>$marker,'text'=>'<p>'.$marker.'</p>','showonweb'=>'Yes']);insertSimpleSection($conn,$record);
 }
 $rowpage=DB::run($conn,'SELECT * FROM pages WHERE id=8')->fetch();$segs=['dj-oli-blog','82'];
 ob_start();include __DIR__.'/../../includes/page-standard-stage.php';$html=ob_get_clean();
 stackCheck(strpos($html,'Before blog marker')<strpos($html,'data-blog-detail-layout="stage"') && strpos($html,'After blog marker')>strpos($html,'data-blog-detail-layout="stage"'),'Blog is not stackable between other sections');
 stackCheck(strpos($html,'blog-related')>strpos($html,'After blog marker'),'Recent blogs cannot follow article sections');
}finally{$conn->rollBack();}
stackCheck(DB::run($conn,'SELECT * FROM content WHERE id=121')->fetch()===$source,'Fixture changes escaped rollback');
echo "PASS: suitable layout groups; Old excluded; one blog layout; banner image-only saves; hidden text and image preservation; layout switching; full image variants; content before/after an article and Recent Blogs. Changes rolled back.\n";
