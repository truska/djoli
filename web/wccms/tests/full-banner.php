<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';require __DIR__.'/../../../private/ContentSpacing.php';require __DIR__.'/../../../private/CmsImages.php';
$conn=DB::connection();$baseURL='https://example.test';
function fullCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function renderFullBanner(array $rowcontent):string{global $conn,$baseURL;ob_start();include __DIR__.'/../../includes/content-banner-full.php';return ob_get_clean();}
$layout=(int)DB::query("SELECT id FROM layout WHERE url='content-banner-full.php' AND archived=0")->fetchColumn();
$row=DB::query('SELECT * FROM content WHERE page=1 AND layout=? AND archived=0 ORDER BY id LIMIT 1',[$layout])->fetch();fullCheck((bool)$row,'Comparison section missing');
$original=DB::query('SELECT * FROM content WHERE id=121')->fetch();$library=new CmsImages($conn);$originalImages=$library->snapshot(121);$fullImages=$library->snapshot((int)$row['id']);
$conn->beginTransaction();
try{
 $html=renderFullBanner($row);fullCheck(substr_count($html,'<img ')===1 && !str_contains($html,'carousel'),'Full banner has controls or multiple images');
 fullCheck(cmsContentSpacing($row)['bottom']===0,'Full banner has default bottom padding');
 $extra=array_slice($originalImages['rows'],1,2);
 foreach($extra as $index=>$image){unset($image['id'],$image['created'],$image['modified']);$image['record_id']=$row['id'];$image['showonweb']=$index===0?'Yes':'No';DB::query('INSERT INTO gallery (`'.implode('`,`',array_keys($image)).'`) VALUES ('.implode(',',array_fill(0,count($image),'?')).')',array_values($image));}
 $items=$library->items($library->snapshot((int)$row['id']));$published=[];$hidden=[];
 foreach($items as $image){if($image['published'])$published[]=$image['large'];else $hidden[]=$image['large'];}
 $seen=[];mt_srand(42);
 for($i=0;$i<60;$i++){$html=renderFullBanner($row);preg_match('/<img src="([^"]+)"/',$html,$match);$src=html_entity_decode($match[1],ENT_QUOTES,'UTF-8');fullCheck(in_array($src,$published,true)&&!in_array($src,$hidden,true),'Unpublished image selected');$seen[$src]=true;fullCheck(substr_count($html,'<img ')===1,'More than one image rendered');}
 fullCheck(count($seen)===count($published),'Random selection always used the same image');
 DB::query("UPDATE gallery SET showonweb='No' WHERE record_id=? AND form_name='content'",[$row['id']]);fullCheck(renderFullBanner($row)==='','Empty banner leaves markup');
}finally{$conn->rollBack();}
fullCheck(DB::query('SELECT * FROM content WHERE id=121')->fetch()===$original && $library->snapshot(121)===$originalImages,'Original scrolling banner changed');
fullCheck($library->snapshot((int)$row['id'])===$fullImages,'Test changed comparison images');
echo "PASS: one random published image, hidden images excluded, no carousel or default padding, empty selection, and independent comparison copy. Fixtures rolled back.\n";
