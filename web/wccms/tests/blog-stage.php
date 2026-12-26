<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../../private/BlogLayouts.php';
$variant=$argv[1] ?? 'multiple';
if(!in_array($variant,['multiple','single','text-only','no-video'],true))throw new RuntimeException('Unknown test variant');
$conn->beginTransaction();
try {
    $before=DB::query('SELECT * FROM blog WHERE id=82')->fetch();
    if($variant==='text-only'){
        DB::query("UPDATE gallery SET archived=1 WHERE form_name='blog' AND record_id=82");
        DB::query("UPDATE blog SET image='',imagebanner=NULL,video='' WHERE id=82");
    }
    if($variant==='single'){
        $first=DB::query("SELECT id FROM gallery WHERE form_name='blog' AND record_id=82 AND archived=0 AND showonweb='Yes' ORDER BY sort,id LIMIT 1")->fetchColumn();
        DB::query("UPDATE gallery SET archived=1 WHERE form_name='blog' AND record_id=82 AND id<>?",[$first]);
    }
    if($variant==='no-video')DB::query("UPDATE blog SET video='' WHERE id=82");
    $segs=['dj-oli-blog','82',$before['slug']];$baseURL='https://dev-djoli.witecanvas.com:28086';
    if(!str_ends_with(cmsBlogDetailLayoutFile($conn,(int)$before['layout']) ?? '','content-blog-stage.php'))throw new RuntimeException('Blog does not select Stage layout');
    ob_start();include __DIR__.'/../../includes/content-blog-stage.php';$html=ob_get_clean();
    $doc=new DOMDocument();@$doc->loadHTML('<!doctype html><html><body>'.$html.'</body></html>');$xp=new DOMXPath($doc);
    $checks=[
        'main text intact'=>str_contains($html,$before['text']),
        'additional text intact'=>str_contains($html,$before['text1']),
        'gallery conditional'=>($xp->query('//*[contains(@class,"blog-stage-photos")]')->length===($variant==='text-only'?0:1)),
        'video conditional'=>($xp->query('//iframe')->length===(in_array($variant,['text-only','no-video'])?0:1)),
        'thumbnail count'=>($xp->query('//*[@data-zoom-id]')->length===($variant==='text-only'||$variant==='single'?0:18)),
        'title present'=>($xp->query('//h1')->length===1),
    ];
    foreach($xp->query('//a[starts-with(@href,"#")]') as $anchor){$id=substr($anchor->getAttribute('href'),1);if($xp->query('//*[@id="'.$id.'"]')->length!==1)throw new RuntimeException('Broken section link');}
    foreach($checks as $label=>$pass)if(!$pass)throw new RuntimeException($label.' failed for '.$variant);
    echo 'PASS: '.$variant.'; content intact; conditional photos/video; matching thumbnail count; valid section links.'.PHP_EOL;
}finally{$conn->rollBack();}
