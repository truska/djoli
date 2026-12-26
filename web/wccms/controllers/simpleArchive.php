<?php
require_once __DIR__.'/../../../private/CmsAccess.php';
/** Archive configuration is deliberately closed: submitted table names are never used. */
function cmsArchiveKinds(): array
{
    return [
        'section'=>['table'=>'content','form'=>8,'url'=>'recordViewv4.php','label'=>'section'],
        'page'=>['table'=>'pages','form'=>4,'url'=>'recordViewv4.php','label'=>'page'],
        'blog'=>['table'=>'blog','form'=>21,'url'=>'recordViewv4.php','label'=>'blog'],
        'mix'=>['table'=>'feeds','form'=>25,'url'=>'recordViewv4.php','label'=>'mix'],
        'announcement'=>['table'=>'announcement','form'=>28,'url'=>'recordViewv4.php','label'=>'announcement'],
        'menu'=>['table'=>'menu','form'=>2,'url'=>'recordPreferences.php','label'=>'menu item'],
    ];
}
function cmsArchiveCan(PDO $db,array $role,string $kind,?array $account=null): bool
{
    if ($kind==='menu') return CmsAccess::allowed($db,$account,'menu');
    $config=cmsArchiveKinds()[$kind] ?? null;
    return $config && (bool)DB::run($db,"SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=? AND m.url=? AND m.showonweb='Yes' AND m.archived=0 AND r.level<=? LIMIT 1",[$config['form'],$config['url'],(int)($role['level'] ?? -1)])->fetchColumn();
}
function cmsArchiveRevision(array $row): string {return hash('sha256',json_encode($row));}
function cmsArchiveRecord(PDO $db,string $kind,int $id,string $revision): void
{
    $config=cmsArchiveKinds()[$kind] ?? null;
    if(!$config || $id<1)throw new RuntimeException('Choose an item to archive.');
    $table=$config['table'];
    $row=DB::run($db,"SELECT * FROM `$table` WHERE id=? AND archived=0 FOR UPDATE",[$id])->fetch();
    if(!$row || ($kind==='mix' && $row['mediatype']!=='musicmix'))throw new RuntimeException('This item is no longer available.');
    if(!hash_equals(cmsArchiveRevision($row),$revision))throw new RuntimeException('This item has changed. Refresh the list before archiving it.');
    DB::run($db,"UPDATE `$table` SET archived=1,showonweb='No'".($kind==='announcement'?",status='hide'":'')." WHERE id=?",[$id]);
    if($kind==='menu' && (int)$row['submenu']===0)DB::run($db,"UPDATE menu SET archived=1,showonweb='No' WHERE menu=? AND submenu>0 AND archived=0",[$row['menu']]);
}
function cmsArchiveReturn(string $url): string
{
    $path=parse_url($url,PHP_URL_PATH);
    if(!in_array($path,['simple-pages.php','simple-page.php','simple-blogs.php','simple-mixes.php','simple-announcements.php','simple-menu.php'],true))return 'dashboard.php';
    $query=[];parse_str(parse_url($url,PHP_URL_QUERY) ?: '',$query);
    $query=array_intersect_key($query,array_flip(['page','p','q','status','type']));
    foreach($query as $key=>$value)if(!is_string($value))unset($query[$key]);
    return $path.($query?'?'.http_build_query($query):'');
}
function cmsArchiveButton(string $kind,array $row,string $return,string $name=''): string
{
    global $conn,$USER,$user;
    if(!cmsArchiveCan($conn,$USER->getUserRole(),$kind,$user))return '';
    // Joined listing columns are excluded from the revision by loading the canonical record.
    $table=cmsArchiveKinds()[$kind]['table'];
    $source=DB::run($conn,"SELECT * FROM `$table` WHERE id=? AND archived=0",[$row['id']])->fetch();
    if(!$source)return '';
    $_SESSION['simple_archive_csrf'] ??= bin2hex(random_bytes(32));
    $escape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
    if($kind==='menu' && $source['isdropdown']==='Yes')$name.=' and its dropdown links';
    $label='Archive '.cmsArchiveKinds()[$kind]['label'].($name!==''?': '.$name:'');
    return '<form class="cms-archive-form" method="post" action="simple-archive.php" data-archive-name="'.$escape($name ?: cmsArchiveKinds()[$kind]['label']).'"><input type="hidden" name="csrf" value="'.$escape($_SESSION['simple_archive_csrf']).'"><input type="hidden" name="kind" value="'.$escape($kind).'"><input type="hidden" name="id" value="'.(int)$source['id'].'"><input type="hidden" name="revision" value="'.cmsArchiveRevision($source).'"><input type="hidden" name="return" value="'.$escape(cmsArchiveReturn($return)).'"><button type="submit" class="cms-archive-button" aria-label="'.$escape($label).'" title="'.$escape($label).'"><svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button></form>';
}
function cmsArchiveNotice(): void
{
    foreach(['simple_archive_notice'=>'message','simple_archive_error'=>'message error'] as $key=>$class){
        if(!empty($_SESSION[$key]))echo '<div class="'.$class.'" role="'.($key==='simple_archive_error'?'alert':'status').'">'.htmlspecialchars($_SESSION[$key],ENT_QUOTES,'UTF-8').'</div>';
        unset($_SESSION[$key]);
    }
}
