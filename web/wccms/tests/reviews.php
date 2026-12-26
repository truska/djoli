<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../includes/review-media.php';
function checkReview(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$before=DB::query('SELECT * FROM testimonial ORDER BY id')->fetchAll();$published=array_filter($before,static fn($r)=>$r['showonweb']==='Yes'&&$r['archived']==='0');
$baseURL='https://example.test';
foreach($published as $review){
 $segs=['dj-oli-review',$review['id']];ob_start();include __DIR__.'/../../includes/content-review.php';$html=ob_get_clean();
 checkReview(str_contains($html,$review['text']),'Full review text omitted or modified');
 $doc=new DOMDocument();@$doc->loadHTML('<meta charset="UTF-8">'.$html);$xp=new DOMXPath($doc);
 checkReview($xp->query('//article[contains(@class,"review-detail")]')->length===1,'Missing/duplicate detail article');
 checkReview($xp->query('//h1')->item(0)->textContent===$review['name'],'Wrong review title');
 checkReview($xp->query('//nav/a[@href="https://example.test/review-index"]')->length===1,'Back link wrong');
 checkReview(str_contains($html,htmlspecialchars($review['from'],ENT_QUOTES,'UTF-8')),'Attribution missing');
 if($review['date']==='0000-00-00')checkReview($xp->query('//time')->length===0,'Invalid date displayed');
 foreach($xp->query('//img[starts-with(@src,"/filestore/")]') as $img)checkReview(is_file(__DIR__.'/../..'.$img->getAttribute('src')),'Missing review image');
}
checkReview(str_contains(siteReviewImages($conn,$before[0])[0]['url'],'/images/blog/'),'Cross-folder legacy image not resolved');
checkReview(siteReviewLegacyImage('../outside.jpg')===null&&siteReviewLegacyImage('missing-review-file.jpg')===null,'Missing/unsafe image accepted');
$segs=['dj-oli-review','invalid'];ob_start();include __DIR__.'/../../includes/content-review.php';$missing=ob_get_clean();checkReview(str_contains($missing,'Review not found'),'Invalid ID not handled');
// Legacy testimonial is MyISAM: mutate only an isolated temporary copy.
$conn->exec('CREATE TEMPORARY TABLE testimonial ENGINE=InnoDB AS SELECT * FROM testimonial');
$conn->beginTransaction();
try{
 foreach(['showonweb'=>'No','archived'=>1] as $field=>$value){
  DB::query('UPDATE testimonial SET `'.$field.'`=? WHERE id=4',[$value]);$segs=['dj-oli-review','4'];ob_start();include __DIR__.'/../../includes/content-review.php';$hidden=ob_get_clean();checkReview(str_contains($hidden,'Review not found')&&!str_contains($hidden,'review-copy-panel'),'Hidden review exposed');DB::query("UPDATE testimonial SET showonweb='Yes',archived=0 WHERE id=4");
 }
 $gallery=DB::query('SELECT id FROM gallery WHERE form_id=27 AND record_id=4 AND archived=0 ORDER BY sort,id LIMIT 1')->fetchColumn();DB::query("UPDATE gallery SET showonweb='No' WHERE id=?",[$gallery]);$record=DB::query('SELECT * FROM testimonial WHERE id=4')->fetch();checkReview(count(siteReviewImages($conn,$record))===1,'Unpublished gallery image exposed');
}finally{$conn->rollBack();$conn->exec('DROP TEMPORARY TABLE testimonial');}
ob_start();include __DIR__.'/../../includes/include-menu.php';$menu=ob_get_clean();$doc=new DOMDocument();@$doc->loadHTML('<meta charset="UTF-8">'.$menu);$xp=new DOMXPath($doc);checkReview($xp->query('//a[normalize-space()="Reviews" and @href="https://example.test/review-index"]')->length===1,'Reviews navigation missing/duplicated/relative');
checkReview(DB::query('SELECT * FROM testimonial ORDER BY id')->fetchAll()===$before,'Stored reviews modified');
echo 'PASS: full text and attribution; available artwork including legacy blog images; one detail article; missing/hidden reviews; invalid date omitted; unpublished gallery hidden; one absolute Reviews menu link; review records unchanged.'.PHP_EOL;
