<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';require __DIR__.'/../controllers/siteStructure.php';
function structureCheck(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$db=DB::connection();$before=websiteMenuRows($db);$header=siteHeaderSettings($db);$db->beginTransaction();
try{
    $input=['name'=>'CMS test contact','slug'=>'cms-test-'.bin2hex(random_bytes(4)),'browser_title'=>'Contact test','description'=>'Test description','published'=>'No'];
    $id=saveWebsitePage($db,0,$input);$page=DB::run($db,'SELECT * FROM pages WHERE id=?',[$id])->fetch();
    structureCheck($page['showonweb']==='No' && (int)$page['layout']===48 && $page['showincms']==='1','New page defaults wrong');
    structureCheck(!DB::run($db,'SELECT id FROM menu WHERE page=?',[$id])->fetch(),'New page automatically added to menu');
    $input['revision']=structureRevision($page);$input['published']='Yes';saveWebsitePage($db,$id,$input);
    structureCheck(DB::run($db,'SELECT showonweb FROM pages WHERE id=?',[$id])->fetchColumn()==='Yes','Page did not publish');
    try{saveWebsitePage($db,$id,$input);throw new LogicException('Stale page accepted');}catch(RuntimeException $expected){}
    $new=['label'=>'CMS test <link>','page'=>$id,'parent'=>0,'position'=>2,'mode'=>'pages','visible'=>'Yes','revision'=>structureRevision(websiteMenuRows($db))];
    saveWebsiteMenu($db,$new);$parent=DB::run($db,'SELECT * FROM menu WHERE page=?',[$id])->fetch();
    $tops=array_values(array_filter(websiteMenuRows($db),static fn($r)=>(int)$r['submenu']===0));structureCheck((int)$tops[1]['id']===(int)$parent['id'],'Top insertion position wrong');
    saveWebsiteMenu($db,['label'=>'Child','page'=>$id,'parent'=>$parent['id'],'position'=>1,'mode'=>'link','visible'=>'Yes','revision'=>structureRevision(websiteMenuRows($db))]);
    $child=DB::run($db,"SELECT * FROM menu WHERE title='Child' AND page=?",[$id])->fetch();
    saveWebsiteMenu($db,['action'=>'move','id'=>$parent['id'],'direction'=>'up','revision'=>structureRevision(websiteMenuRows($db))]);
    $parentAfter=DB::run($db,'SELECT * FROM menu WHERE id=?',[$parent['id']])->fetch();$childAfter=DB::run($db,'SELECT * FROM menu WHERE id=?',[$child['id']])->fetch();
    structureCheck($parentAfter['menu']===$childAfter['menu'] && (int)$parentAfter['menu']===10,'Moving dropdown separated children');
    // Every existing child remains associated with its original parent after renumbering.
    foreach($before as $original)if((int)$original['submenu']>0){$oldParents=array_values(array_filter($before,static fn($r)=>(int)$r['submenu']===0 && $r['menu']===$original['menu']));$p=DB::run($db,'SELECT menu FROM menu WHERE id=?',[$oldParents[0]['id']])->fetchColumn();$c=DB::run($db,'SELECT menu FROM menu WHERE id=?',[$original['id']])->fetchColumn();structureCheck($p===$c,'Existing dropdown children changed parent');}
    // Public navigation escapes labels and excludes unpublished target pages.
    $conn=$db;$baseURL='https://example.test';$_SERVER['REQUEST_URI']='/';
    ob_start();include __DIR__.'/../../includes/header-menu.php';$html=ob_get_clean();
    structureCheck(str_contains($html,'CMS test &lt;link&gt;') && !str_contains($html,'CMS test <link>'),'Menu label was not escaped');
    DB::run($db,"UPDATE pages SET showonweb='No' WHERE id=?",[$id]);
    ob_start();include __DIR__.'/../../includes/header-menu.php';$hiddenHtml=ob_get_clean();
    structureCheck(!str_contains($hiddenHtml,'CMS test &lt;link&gt;'),'Unpublished page appears in menu');
    // Child movement cannot cross its dropdown or affect top-level positions.
    saveWebsiteMenu($db,['label'=>'Second child','page'=>$id,'parent'=>$parent['id'],'position'=>2,'mode'=>'link','visible'=>'Yes','revision'=>structureRevision(websiteMenuRows($db))]);
    $second=DB::run($db,"SELECT id FROM menu WHERE title='Second child' AND page=?",[$id])->fetchColumn();
    $topBefore=array_values(array_filter(websiteMenuRows($db),static fn($r)=>(int)$r['submenu']===0));
    saveWebsiteMenu($db,['action'=>'move','id'=>$second,'direction'=>'up','revision'=>structureRevision(websiteMenuRows($db))]);
    $children=DB::run($db,'SELECT id FROM menu WHERE menu=? AND submenu>0 AND archived=0 ORDER BY submenu,sort,id',[$parentAfter['menu']])->fetchAll(PDO::FETCH_COLUMN);
    structureCheck((int)$children[0]===(int)$second,'Child did not move within current level');
    $boundaryBefore=websiteMenuRows($db);
    saveWebsiteMenu($db,['action'=>'move','id'=>$second,'direction'=>'up','revision'=>structureRevision($boundaryBefore)]);
    structureCheck(websiteMenuRows($db)===$boundaryBefore,'First child crossed its level boundary');
    structureCheck(array_values(array_filter(websiteMenuRows($db),static fn($r)=>(int)$r['submenu']===0))===$topBefore,'Child move affected top level');
    foreach(['No','Yes'] as $status){$beforePublication=websiteMenuRows($db);saveWebsiteMenu($db,['action'=>'publication','id'=>$second,'published'=>$status,'revision'=>structureRevision($beforePublication)]);$actual=DB::run($db,'SELECT * FROM menu WHERE id=?',[$second])->fetch();structureCheck($actual['showonweb']===$status,'Publication action failed');foreach($beforePublication as $unchanged)if((int)$unchanged['id']!==(int)$second)structureCheck(DB::run($db,'SELECT * FROM menu WHERE id=?',[$unchanged['id']])->fetch()===$unchanged,'Publication affected another item');}
    $rev=structureRevision(websiteMenuRows($db));
    saveWebsiteMenu($db,['id'=>$child['id'],'label'=>'Child edited','page'=>$id,'parent'=>$parent['id'],'position'=>1,'mode'=>'link','visible'=>'No','revision'=>$rev]);
    structureCheck(DB::run($db,'SELECT showonweb FROM menu WHERE id=?',[$child['id']])->fetchColumn()==='No','Hide did not save');
    try{saveWebsiteMenu($db,['action'=>'move','id'=>$parent['id'],'direction'=>'down','revision'=>$rev]);throw new LogicException('Stale menu accepted');}catch(RuntimeException $expected){}
    foreach(['bad/url','../oops','wccms'] as $bad){try{saveWebsitePage($db,0,array_replace($input,['slug'=>$bad]));throw new LogicException('Invalid slug accepted');}catch(RuntimeException $expected){}}
    $updated=array_replace($header,['tagline'=>'Changed tagline','alt'=>'Photo description']);DB::run($db,"UPDATE cms_site_settings SET value=? WHERE name='header'",[json_encode($updated)]);structureCheck(siteHeaderSettings($db)===$updated,'Header settings failed round trip');
}finally{$db->rollBack();}
structureCheck(websiteMenuRows($db)===$before && siteHeaderSettings($db)===$header,'Test left changes behind');
echo "PASS: create unpublished page, optional menu placement, publication, safe addresses, stale saves, dropdown grouping/order/visibility, settings round trip. Database changes rolled back.\n";
