<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';
require __DIR__.'/../../../private/StandardPageLayout.php';
$conn=DB::connection(); $baseURL='https://example.test';
function stageCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function stageRender(array $rowcontent,int $standardSectionOrdinal=1):string{
    global $conn,$baseURL;
    ob_start(); include __DIR__.'/../../includes/content-standard-stage.php'; return ob_get_clean();
}
$source=DB::query('SELECT * FROM content WHERE page IN (1,2) ORDER BY id')->fetchAll();
$conn->beginTransaction();
try{
    foreach($source as $section){
        if((int)$section['layout']!==8)continue;
        $html=stageRender($section);
        stageCheck(str_contains($html,$section['text']),'Main text lost.');
        foreach(['text1','text2','text3'] as $key){if(standardSectionHasText($section[$key] ?? ''))stageCheck(str_contains($html,$section[$key]),'Additional text lost.');}
        if($section['video'])stageCheck(str_contains($html,'https://player.vimeo.com/video/'.$section['video']),'Vimeo video lost.');
    }
    $row=DB::query('SELECT * FROM content WHERE id=41')->fetch();
    $single=stageRender($row);stageCheck(str_contains($single,'data-image-count="1"')&&!str_contains($single,'data-zoom-id='),'Single image should have no thumbnail strip.');
    stageCheck(str_contains(stageRender($row,2),'standard-stage-reverse'),'Alternation failed.');
    foreach(['50%'=>50,'60%'=>60,'70%'=>70,'80%'=>80,'100%'=>100] as $width=>$expected){$p=standardSectionPresentation(array_replace($row,['left_width'=>$width]),1);stageCheck($p['text']===$expected && $p['stacked']===($expected===100),'Column width ignored.');}
    $seed=DB::query('SELECT * FROM gallery WHERE archived=0 LIMIT 1')->fetch();
    stageCheck((bool)$seed,'Gallery fixture unavailable.');
    unset($seed['id'],$seed['created'],$seed['modified']);
    $seed=array_replace($seed,['record_id'=>$row['id'],'form_id'=>8,'form_name'=>'content','image'=>$row['image'],'folder_name'=>'images/content/','asset_id'=>null,'showonweb'=>'Yes','archived'=>0]);
    DB::query('INSERT INTO gallery (`'.implode('`,`',array_keys($seed)).'`) VALUES ('.implode(',',array_fill(0,count($seed),'?')).')',array_values($seed));
    $multiple=stageRender($row);stageCheck(str_contains($multiple,'data-image-count="2"')&&substr_count($multiple,'data-zoom-id=')===2,'Multiple-image selectors missing.');
    DB::query("UPDATE gallery SET showonweb='No' WHERE record_id=? AND form_name='content'",[$row['id']]);
    stageCheck(str_contains(stageRender($row),'data-image-count="1"'),'Unpublished gallery image appeared.');
    DB::query("UPDATE content SET image='' WHERE id=?",[$row['id']]);$row['image']='';
    stageCheck(str_contains(stageRender($row),'standard-stage-text-only'),'Empty media column not removed.');
    $row['video']='173328367';$video=stageRender($row);stageCheck(!str_contains($video,'standard-stage-text-only')&&str_contains($video,'player.vimeo.com/video/173328367'),'Video-only section failed.');
    $row['showheading']='No';$row['video']='';$hidden=stageRender($row);stageCheck(str_contains($hidden,'class="visually-hidden"'),'Heading visibility ignored.');
    $p=standardSectionPresentation(array_replace($row,['halignment'=>'center','bgcolor'=>'dark','padding-top'=>22,'padding-bottom'=>33]),1);
    stageCheck($p['align']==='center'&&$p['background']==='dark'&&$p['top']===22&&$p['bottom']===33,'Existing presentation fields ignored.');
    stageCheck(!standardSectionHasText('<p>&nbsp;</p>')&&!standardSectionHasText('<!-- legacy comment -->'),'Empty spacing/comment fields visible.');
}finally{$conn->rollBack();}
stageCheck(DB::query('SELECT * FROM content WHERE page IN (1,2) ORDER BY id')->fetchAll()===$source,'Source records were changed.');
echo "PASS: original text/additional fields, width/alignment/background/spacing settings, alternation, heading visibility, single/multiple/hidden/no images, video-only sections, and unchanged source records. All fixtures rolled back.\n";
