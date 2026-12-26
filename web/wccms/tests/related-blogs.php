<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../../private/PublicBlogIndex.php';
function checkRelatedBlog(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$original=DB::query('SELECT * FROM blog ORDER BY id')->fetchAll();
$latest=DB::query("SELECT id FROM blog WHERE showonweb='Yes' AND archived=0 ORDER BY date DESC,id DESC LIMIT 9")->fetchAll(PDO::FETCH_COLUMN);
foreach([$latest[0],$latest[1]] as $current){
 $expected=array_values(array_filter($latest,static fn($id)=>$id!==$current));
 checkRelatedBlog(array_column(publicBlogRelatedPosts($conn,(int)$current),'id')===array_slice($expected,0,8),'Current post exclusion/order/ninth-post fill failed');
}
$layout=DB::query("SELECT * FROM layout WHERE url='content-blog-related.php'")->fetch();
checkRelatedBlog($layout && $layout['type']==='recent-blog'&&$layout['blog_detail']==='0'&&$layout['showonweb']==='Yes'&&$layout['archived']==='0','Not a regular selectable CMS layout');
$rowcontent=DB::query('SELECT * FROM content WHERE id=60')->fetch();checkRelatedBlog($rowcontent['layout']===$layout['id'],'Related content element not assigned');
$segs=['dj-oli-blog',$latest[0]];$baseURL='https://example.test';$_GET=['blog_search'=>'no-match','blog_page'=>9];
ob_start();include __DIR__.'/../../includes/content-blog-related.php';$html=ob_get_clean();$doc=new DOMDocument();@$doc->loadHTML('<meta charset="UTF-8">'.$html);$xp=new DOMXPath($doc);
checkRelatedBlog($xp->query('//article[contains(@class,"blog-index-card")]')->length===8,'Not eight cards');checkRelatedBlog($xp->query('//form')->length===0&&!str_contains($html,'blog-index-pagination'),'Search or pagination in compact block');
checkRelatedBlog($xp->query('//header/h2')->item(0)->textContent==='See Recent Blogs','Wrong heading');checkRelatedBlog($xp->query('//header/a[@href="https://example.test/blog-index"]')->length===1,'Full index link missing');
foreach($xp->query('//article/a') as $a){checkRelatedBlog(!str_contains($a->getAttribute('href'),'/'.$latest[0].'/'),'Current post visible');checkRelatedBlog($xp->query('//*[@id="'.$a->getAttribute('aria-labelledby').'"]')->length===1,'Card label missing/duplicated');}
$segs=['another-page'];ob_start();include __DIR__.'/../../includes/content-blog-related.php';$elsewhere=ob_get_clean();checkRelatedBlog(str_contains($elsewhere,'/'.$latest[0].'/'),'Reusable preview does not include latest post on other pages');
$conn->exec('CREATE TEMPORARY TABLE blog ENGINE=InnoDB AS SELECT * FROM blog');
try{
 DB::query("UPDATE blog SET showonweb='No' WHERE id=?",[$latest[1]]);DB::query('UPDATE blog SET archived=1 WHERE id=?',[$latest[2]]);
 $filtered=publicBlogRelatedPosts($conn,(int)$latest[0]);checkRelatedBlog(count($filtered)===8&&!in_array($latest[1],array_column($filtered,'id'),true)&&!in_array($latest[2],array_column($filtered,'id'),true),'Hidden/archived posts exposed or no fill');
}finally{$conn->exec('DROP TEMPORARY TABLE blog');}
checkRelatedBlog(DB::query('SELECT * FROM blog ORDER BY id')->fetchAll()===$original,'Blog records changed');
echo 'PASS: latest/second-post exclusions; ninth post fills eighth slot; eight newest published posts; reusable CMS layout; heading/index link; no search/pagination; valid card labels; blog records unchanged.'.PHP_EOL;
