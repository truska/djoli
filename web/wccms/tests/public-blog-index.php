<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../../private/PublicBlogIndex.php';
function checkPublicBlogIndex(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$initial=publicBlogIndexState($conn,[]);$ids=[];
checkPublicBlogIndex($initial['perPage']===24,'Public index must allow eight rows of three');
for($page=1;$page<=$initial['pages'];$page++){
 $state=publicBlogIndexState($conn,['blog_page'=>$page]);
 checkPublicBlogIndex(count($state['posts'])<=24,'Page exceeds eight desktop rows');
 foreach($state['posts'] as $post){checkPublicBlogIndex(!in_array($post['id'],$ids,true),'Duplicate post across pages');$ids[]=$post['id'];}
}
checkPublicBlogIndex(count($ids)===$initial['total'],'Some published posts missing');
checkPublicBlogIndex(publicBlogIndexState($conn,['blog_page'=>PHP_INT_MAX])['page']===$initial['pages'],'Out-of-range page not clamped');
checkPublicBlogIndex(publicBlogIndexState($conn,['blog_search'=>['bad'],'blog_page'=>['bad']])['page']===1,'Invalid request parameters not handled');
$conn->beginTransaction();
try{
 $testIds=array_slice($ids,0,3);checkPublicBlogIndex(count($testIds)===3,'Need three posts for filtering checks');
 $token='Index-check-'.bin2hex(random_bytes(8));
 foreach($testIds as $id)DB::query('UPDATE blog SET shorttext=? WHERE id=?',[$token,$id]);
 DB::query("UPDATE blog SET showonweb='No' WHERE id=?",[$testIds[1]]);
 DB::query('UPDATE blog SET archived=1 WHERE id=?',[$testIds[2]]);
 $filtered=publicBlogIndexState($conn,['blog_search'=>$token]);
 checkPublicBlogIndex($filtered['total']===1 && $filtered['posts'][0]['id']===$testIds[0],'Search exposes unpublished or archived posts');
 DB::query('UPDATE blog SET shorttext=?,text1=? WHERE id=?',['',$token.' literal_100%!', $testIds[0]]);
 checkPublicBlogIndex(publicBlogIndexState($conn,['blog_search'=>$token.' literal_100%!'])['total']===1,'Additional text/literal wildcard search failed');
 checkPublicBlogIndex(publicBlogIndexState($conn,['blog_search'=>$token.' literalX100XX!'])['total']===0,'Search treats wildcards incorrectly');
 $url=publicBlogIndexUrl('https://example.test','one & two',2);
 checkPublicBlogIndex($url==='https://example.test/blog-index?blog_search=one%20%26%20two&blog_page=2#blog-results','Pagination loses query or results anchor');
 $segs=['blog-index'];$baseURL='https://example.test';$rowcontent=['showheading'=>'Yes','heading'=>'Oli’s blog'];$_GET=['blog_search'=>$token];
 ob_start();include __DIR__.'/../../includes/content-blog-home.php';$html=ob_get_clean();
 checkPublicBlogIndex(str_contains($html,'blog-index-grid') && str_contains($html,'Clear search'),'Search result rendering failed');
 $_GET=['blog_search'=>bin2hex(random_bytes(24))];ob_start();include __DIR__.'/../../includes/content-blog-home.php';$empty=ob_get_clean();
 checkPublicBlogIndex(str_contains($empty,'No matching stories just yet.') && !str_contains($empty,'class="blog-index-grid"'),'Empty result state failed');
}finally{$conn->rollBack();}
echo 'PASS: up to 24 per page; no missing/duplicate posts; bounded page input; literal search including additional text; unpublished/archived exclusion; search-preserving pagination; result/empty states. Database changes rolled back.'.PHP_EOL;
