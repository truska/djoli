<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../../private/bootstrap.php';
require_once __DIR__.'/../../../private/PublicMixIndex.php';
function checkPublicMix(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$initial=publicMixIndexState($conn,[]);$ids=[];
for($page=1;$page<=$initial['pages'];$page++){
 $state=publicMixIndexState($conn,['mix_page'=>$page]);checkPublicMix(count($state['posts'])<=6,'More than six mixes');
 foreach($state['posts'] as $post){checkPublicMix(!in_array($post['id'],$ids,true),'Duplicate mix');checkPublicMix($post['mediatype']==='musicmix','Video exposed');$ids[]=$post['id'];}
}
checkPublicMix(count($ids)===$initial['total'],'Missing mixes');
checkPublicMix(publicMixIndexState($conn,['mix_page'=>PHP_INT_MAX])['page']===$initial['pages'],'Page not clamped');
checkPublicMix(publicMixIndexState($conn,['mix_page'=>[],'mix_search'=>[]])['page']===1,'Invalid query not handled');
checkPublicMix(publicMixIndexUrl('https://example.test','A & B',2)==='https://example.test/my-mixes?mix_search=A%20%26%20B&mix_page=2#mix-results','Search URL not preserved');
$conn->beginTransaction();
try{
 $token='Mix-index-'.bin2hex(random_bytes(6)).'_100%!';$testIds=array_slice($ids,0,3);
 foreach($testIds as $id)DB::query('UPDATE feeds SET title=? WHERE id=?',[$token,$id]);
 DB::query("UPDATE feeds SET showonweb='No' WHERE id=?",[$testIds[1]]);DB::query('UPDATE feeds SET archived=1 WHERE id=?',[$testIds[2]]);
 $video=DB::query("SELECT id FROM feeds WHERE mediatype='video' AND archived=0 LIMIT 1")->fetchColumn();if($video)DB::query('UPDATE feeds SET title=? WHERE id=?',[$token,$video]);
 $filtered=publicMixIndexState($conn,['mix_search'=>$token]);checkPublicMix($filtered['total']===1&&$filtered['posts'][0]['id']===$testIds[0],'Hidden/archived/video leaked into search');
 checkPublicMix(publicMixIndexState($conn,['mix_search'=>str_replace('_100%!','X100XX!',$token)])['total']===0,'Wildcard characters not literal');
 $segs=['my-mixes'];$rowcontent=['showheading'=>'Yes','heading'=>'Recent Mixes','subheading'=>'Mixes'];$baseURL='https://example.test';$_GET=[];
 ob_start();include __DIR__.'/../../includes/content-media-home.php';$html=ob_get_clean();
 $doc=new DOMDocument();@$doc->loadHTML($html);$xp=new DOMXPath($doc);
 checkPublicMix($xp->query('//article[contains(@class,"mix-index-card")]')->length===6,'Not six cards');
 foreach($xp->query('//article//a') as $a)checkPublicMix(str_starts_with($a->getAttribute('href'),'https://www.mixcloud.com/')&&$a->getAttribute('target')==='_blank','Invalid listen link');
 checkPublicMix(!str_contains($html,'/good-friday-18-april-2025/8-april-2025/'),'Malformed old link rendered');
 ob_start();include __DIR__.'/../../includes/content-recent-media.php';$extra=ob_get_clean();checkPublicMix(trim($extra)==='','Recent block duplicates paginated cards');
 $_GET=['mix_search'=>bin2hex(random_bytes(24))];ob_start();include __DIR__.'/../../includes/content-mix-index.php';$empty=ob_get_clean();checkPublicMix(str_contains($empty,'No matching mixes just yet.'),'Empty state missing');
}finally{$conn->rollBack();}
echo 'PASS: bounded six-mix pages; no duplicates/missing mixes; title search with literal wildcards; hidden/archived/video exclusion; safe direct links; no duplicate recent block; empty results. Database changes rolled back.'.PHP_EOL;
