<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../../private/PublicReviewIndex.php';
function checkReviewIndex(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$before=DB::query('SELECT * FROM testimonial ORDER BY id')->fetchAll();
// The original is MyISAM. All fixture writes target this private temporary copy.
$conn->exec('CREATE TEMPORARY TABLE testimonial ENGINE=InnoDB AS SELECT * FROM testimonial');
try{
 $token='Review-index-'.bin2hex(random_bytes(6));
 for($i=0;$i<30;$i++){
  $row=$before[0];$row['id']=10001+$i;$row['name']=$token.' literal_100%! '.$i;$row['from']='Reviewer '.$i;$row['company']='';$row['text']='<p>A full review.</p>';$row['shorttext']='Summary';$row['image']='';$row['video']='';$row['date']='2026-12-21';$row['showonweb']=$i===28?'No':'Yes';$row['archived']=$i===29?1:0;
  if($i===0)$row['company']=$token.' Organisation';if($i===1)$row['from']=$token.' Person';if($i===2)$row['shorttext']=$token.' Summaryonly';if($i===3)$row['text']='<p>'.$token.' Bodyonly</p>';
  DB::query('INSERT INTO testimonial (`'.implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',array_fill(0,count($row),'?')).')',array_values($row));
 }
 $first=publicReviewIndexState($conn,[]);checkReviewIndex($first['perPage']===24&&count($first['posts'])===24&&$first['pages']===2,'Not 24 reviews per page');$seen=[];
 for($page=1;$page<=$first['pages'];$page++)foreach(publicReviewIndexState($conn,['review_page'=>$page])['posts'] as $post){checkReviewIndex(!isset($seen[$post['id']]),'Duplicate across pages');$seen[$post['id']]=true;}
 checkReviewIndex(count($seen)===$first['total'],'Missing reviews');checkReviewIndex(!isset($seen[10029])&&!isset($seen[10030]),'Hidden/archived review exposed');
 checkReviewIndex(publicReviewIndexState($conn,['review_page'=>PHP_INT_MAX])['page']===2,'Out-of-range page not clamped');
 checkReviewIndex(publicReviewIndexState($conn,['review_search'=>[],'review_page'=>[]])['page']===1,'Bad query not handled');
 checkReviewIndex(publicReviewIndexState($conn,['review_search'=>$token.' literal_100%!'])['total']===28,'Literal wildcard/title search failed');
 checkReviewIndex(publicReviewIndexState($conn,['review_search'=>$token.' literalX100XX!'])['total']===0,'Wildcards treated as patterns');
 foreach(['Organisation','Person','Summaryonly','Bodyonly'] as $field)checkReviewIndex(publicReviewIndexState($conn,['review_search'=>$token.' '.$field])['total']===1,'Search field missing: '.$field);
 checkReviewIndex(publicReviewIndexExcerpt(['shorttext'=>'<b>Hello &amp; goodbye</b>','text'=>'Fallback'])==='Hello & goodbye','Excerpt not plain text');
 checkReviewIndex(publicReviewIndexUrl('https://example.test','A & B',2)==='https://example.test/review-index?review_search=A%20%26%20B&review_page=2#review-results','Search not preserved in URLs');
 $baseURL='https://example.test';$rowcontent=['showheading'=>'Yes','heading'=>'Reviews','subheading'=>''];$_GET=[];
 ob_start();include __DIR__.'/../../includes/content-reviews-home.php';$html=ob_get_clean();$doc=new DOMDocument();@$doc->loadHTML('<meta charset="UTF-8">'.$html);$xp=new DOMXPath($doc);
 checkReviewIndex($xp->query('//article[contains(@class,"review-index-card")]')->length===24,'Wrong card count');checkReviewIndex($xp->query('//nav[contains(@class,"blog-index-pagination")]')->length===2,'Top/bottom pagination missing');
 foreach($xp->query('//article/a') as $a)checkReviewIndex((bool)preg_match('~^https://example.test/dj-oli-review/[0-9]+$~',$a->getAttribute('href')),'Detail link invalid');
 $_GET=['review_search'=>bin2hex(random_bytes(20))];ob_start();include __DIR__.'/../../includes/content-reviews-home.php';$empty=ob_get_clean();checkReviewIndex(str_contains($empty,'No matching reviews just yet.'),'Empty state missing');
}finally{$conn->exec('DROP TEMPORARY TABLE testimonial');}
checkReviewIndex(DB::query('SELECT * FROM testimonial ORDER BY id')->fetchAll()===$before,'Real testimonials changed');
echo 'PASS: 24 review cards per page; complete stable pagination; literal search across title/reviewer/company/summary/text; hidden/archived exclusion; top/bottom pagination; detail links; empty results. Real reviews unchanged.'.PHP_EOL;
