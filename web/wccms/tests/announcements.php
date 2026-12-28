<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';
require __DIR__.'/../controllers/simpleAnnouncements.php';
function checkAnnouncement(bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } }
$conn = DB::connection();
$input = ['text'=>'<p>Test announcement</p>','bgcolor'=>'#000000','textcolor'=>'#ffffff','showfrom'=>'2026-12-23','showto'=>'2027-12-23','status'=>'hide','showonweb'=>'No','sort'=>'0'];
$before = DB::query("SELECT * FROM announcement WHERE announcement_type='announcement' ORDER BY id")->fetchAll();
$conn->beginTransaction();
try {
    $id = saveSuperAnnouncement($conn, 0, $input, '');
    $record = DB::query('SELECT * FROM announcement WHERE id=?',[$id])->fetch();
    checkAnnouncement($record['announcement_type']==='super' && $record['text']===$input['text'] && $record['showonweb']==='No', 'New record did not preserve type, text or visibility.');
    $revision = hash('sha256',json_encode($record));
    $input['text'] = '<p>Updated announcement</p>';
    saveSuperAnnouncement($conn,$id,$input,$revision);
    checkAnnouncement(DB::query('SELECT text FROM announcement WHERE id=?',[$id])->fetchColumn()===$input['text'], 'Text update failed.');
    try { saveSuperAnnouncement($conn,$id,$input,$revision); throw new LogicException('Stale save allowed.'); } catch (RuntimeException $error) {}
    foreach (['text'=>'','bgcolor'=>'bad','showfrom'=>'2026-02-30','showto'=>'2026-01-01','sort'=>'-1','status'=>'bad','showonweb'=>'bad'] as $key=>$value) {
        try { superAnnouncementValues(array_replace($input,[$key=>$value])); throw new LogicException('Invalid '.$key.' accepted.'); } catch (RuntimeException $error) {}
    }
    $barId = DB::query("SELECT id FROM announcement WHERE announcement_type='announcement' AND archived=0 LIMIT 1")->fetchColumn();
    if ($barId) { try { saveSuperAnnouncement($conn,(int)$barId,$input,''); throw new LogicException('Bar edited through Super Announcement.'); } catch (RuntimeException $error) {} }
    checkAnnouncement(DB::query("SELECT * FROM announcement WHERE announcement_type='announcement' ORDER BY id")->fetchAll()===$before, 'Existing announcement bars changed.');
    $barInput = array_replace($input, ['heading'=>'Test bar heading','shortheading'=>'Test bar']);
    $newBar = saveAnnouncement($conn,0,$barInput,'','announcement');
    $bar = DB::query('SELECT * FROM announcement WHERE id=?',[$newBar])->fetch();
    checkAnnouncement($bar['announcement_type']==='announcement' && $bar['heading']==='Test bar heading' && $bar['shortheading']==='Test bar', 'Bar creation failed.');
    $barInput['heading'] = 'Updated bar heading';
    saveAnnouncement($conn,$newBar,$barInput,hash('sha256',json_encode($bar)),'announcement');
    checkAnnouncement(DB::query('SELECT heading FROM announcement WHERE id=?',[$newBar])->fetchColumn()==='Updated bar heading', 'Bar editing failed.');
    try { saveAnnouncement($conn,$id,$barInput,'','announcement'); throw new LogicException('Super Announcement edited through bar tab.'); } catch (RuntimeException $error) {}
    foreach ([[$id,'super'],[$newBar,'announcement']] as [$target,$type]) {
        $original=DB::query('SELECT * FROM announcement WHERE id=?',[$target])->fetch();
        publishAnnouncement($conn,$target,'Yes',$type);
        $published=DB::query('SELECT * FROM announcement WHERE id=?',[$target])->fetch();
        checkAnnouncement($published['showonweb']==='Yes' && $published['status']===$original['status'],'Publishing changed initial display state');
        foreach (['text','heading','shortheading','showfrom','showto','bgcolor','textcolor','sort'] as $field) checkAnnouncement($published[$field]===$original[$field],'Publishing changed '.$field);
        publishAnnouncement($conn,$target,'No',$type);
        $hidden=DB::query('SELECT * FROM announcement WHERE id=?',[$target])->fetch();
        checkAnnouncement($hidden['showonweb']==='No' && $hidden['status']===$original['status'],'Unpublishing changed initial display state');
        foreach (['bad',''] as $bad) { try { publishAnnouncement($conn,$target,$bad,$type); throw new LogicException('Invalid publication status accepted'); } catch (RuntimeException $e) {} }
        try { publishAnnouncement($conn,$target,'Yes',$type==='super'?'announcement':'super'); throw new LogicException('Cross-tab publication accepted'); } catch (RuntimeException $e) {}
        $newest=saveAnnouncement($conn,0,array_replace($barInput,['showfrom'=>'2030-01-01','showto'=>'2031-01-01']),'',$type);
        $ids=array_column(announcementList($conn,$type),'id');
        checkAnnouncement(array_search((string)$newest,$ids,true)<array_search((string)$target,$ids,true),'List not sorted by newest From date first');
        DB::query('UPDATE announcement SET archived=1 WHERE id=?',[$newest]);
        checkAnnouncement(!in_array((string)$newest,array_column(announcementList($conn,$type),'id'),true),'Archived announcement listed');
        try { publishAnnouncement($conn,$newest,'Yes',$type); throw new LogicException('Archived announcement published'); } catch (RuntimeException $e) {}
    }
    // Only publication and dates determine whether either type renders.
    DB::query('UPDATE announcement SET showonweb=?', ['No']);
    $baseURL=''; $homePage='Yes';
    $render = static function(string $file) use ($conn,$baseURL,$homePage): string {
        ob_start(); include __DIR__.'/../../includes/'.$file; return ob_get_clean();
    };
    foreach (['show','hide'] as $initial) {
        DB::query('UPDATE announcement SET status=?,showonweb=?,showfrom=?,showto=? WHERE id=?',[$initial,'Yes',date('Y-m-d'),date('Y-m-d'),$newBar]);
        $html=$render('announcement.php');
        checkAnnouncement(str_contains($html, "id='announcementCollapse-".$newBar."'"),'Published bar missing for '.$initial);
        checkAnnouncement(str_contains($html, "aria-expanded='".($initial==='show'?'true':'false')."'"),'Incorrect initial aria-expanded state');
        checkAnnouncement(str_contains($html, "class='".($initial==='show'?'collapse show':'collapse')."' id='announcementCollapse-".$newBar."'"),'Incorrect initial collapse class');
        publishAnnouncement($conn,$newBar,'No','announcement');
        checkAnnouncement(!str_contains($render('announcement.php'), "id='announcementCollapse-".$newBar."'"),'Unpublished bar rendered');
    }
    DB::query('UPDATE announcement SET status=?,showonweb=?,showfrom=?,showto=? WHERE id=?',['hide','Yes',date('Y-m-d'),date('Y-m-d'),$id]);
    checkAnnouncement(str_contains($render('super-announcement.php'),'id="super-announcement"'),'Legacy hidden status blocked published Super announcement');
    publishAnnouncement($conn,$id,'No','super');
    checkAnnouncement(!str_contains($render('super-announcement.php'),'id="super-announcement"'),'Unpublished Super announcement rendered');
    $superWithoutStatus=$input; unset($superWithoutStatus['status']);
    $newSuper=saveSuperAnnouncement($conn,0,$superWithoutStatus,'');
    checkAnnouncement(DB::query('SELECT status FROM announcement WHERE id=?',[$newSuper])->fetchColumn()==='show','Super save did not normalise unused status');
    foreach (['announcement','super'] as $type) {
        for($i=0;$i<25;$i++) saveAnnouncement($conn,0,array_replace($barInput,['heading'=>'Pagination test '.$i,'showfrom'=>'2032-01-01','showto'=>'2033-01-01']),'',$type);
        $first=announcementListState($conn,$type,1);$second=announcementListState($conn,$type,2);
        checkAnnouncement(count($first['items'])===24 && $first['pages']>=2 && count($second['items'])>0,'Announcement page size or second page failed');
        checkAnnouncement(!array_intersect(array_column($first['items'],'id'),array_column($second['items'],'id')),'Announcement pages overlap');
        foreach($second['items'] as $item)checkAnnouncement($item['announcement_type']===$type,'Pagination mixed announcement tabs');
        checkAnnouncement(announcementListState($conn,$type,999)['page']===$first['pages'] && announcementListState($conn,$type,0)['page']===1,'Out-of-range page not clamped');
    }
    echo "PASS: both types create/edit, headings, unpublished defaults, stale-save protection, input validation, announcement type isolation, newest-first lists, and safe list publication toggles, and 24-item pagination on both tabs. Database changes rolled back.\n";
} finally { $conn->rollBack(); }
