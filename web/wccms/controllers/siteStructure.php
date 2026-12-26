<?php
require_once __DIR__.'/../../../private/SiteHeaderSettings.php';
function structureAccess(array $role, int $form, string $url): bool
{
    return (bool)DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=? AND m.url=? AND m.showonweb='Yes' AND r.level<=? LIMIT 1",[$form,$url,(int)($role['level'] ?? -1)])->fetchColumn();
}
function structureRevision(array $row): string { return hash('sha256',json_encode($row)); }
function structureText(array $input,string $key,int $max,bool $required=true): string
{
    $value=trim((string)($input[$key] ?? ''));
    if (($required && $value==='') || mb_strlen($value)>$max) throw new RuntimeException('Please complete '.str_replace('_',' ',$key).' (maximum '.$max.' characters).');
    return $value;
}
function saveWebsitePage(PDO $db, int $id, array $input): int
{
    $old=$id ? DB::run($db,'SELECT * FROM pages WHERE id=? AND archived=0 FOR UPDATE',[$id])->fetch() : null;
    if ($id && (!$old || !hash_equals(structureRevision($old),(string)($input['revision'] ?? '')))) throw new RuntimeException('This page has changed. Reload it before saving.');
    $name=structureText($input,'name',56); $slug=strtolower(structureText($input,'slug',64));
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)) throw new RuntimeException('Use letters, numbers and single hyphens for the page address.');
    if (in_array($slug,['wccms','filestore','css','js','includes','private','index','inside','api'],true)) throw new RuntimeException('Please choose a different page address.');
    if (DB::run($db,'SELECT id FROM pages WHERE slug=? AND id<>?',[$slug,$id])->fetch()) throw new RuntimeException('That page address is already in use.');
    $published=($input['published'] ?? '')==='Yes' ? 'Yes':'No';
    $title=structureText($input,'browser_title',256,false);
    $description=structureText($input,'description',256,false);
    if ($old) {
        DB::run($db,'UPDATE pages SET name=?,slug=?,titletag=?,metadescription=?,showonweb=? WHERE id=?',[$name,$slug,$title,$description,$published,$id]);
    } else {
        DB::run($db,"INSERT INTO pages(title,name,slug,imagebg,titletag,metadescription,metakeywords,layout,showincms,showonweb,sort) VALUES (?,?,?,'',?,?,'',48,1,?,?)",[mb_substr($name,0,32),$name,$slug,$title,$description,$published,(int)DB::run($db,'SELECT COALESCE(MAX(sort),0)+10 FROM pages')->fetchColumn()]);
        $id=(int)$db->lastInsertId();
    }
    return $id;
}
function websiteMenuRows(PDO $db,bool $lock=false): array { return DB::run($db,'SELECT * FROM menu WHERE archived=0 ORDER BY menu,submenu,sort,id'.($lock?' FOR UPDATE':''))->fetchAll(); }
/** Each top-level group keeps its existing children when positions change. */
function orderWebsiteMenu(PDO $db,array $rows,array $tops): void
{
    foreach ($tops as $position=>$top) {
        DB::run($db,'UPDATE menu SET menu=? WHERE id=?',[($position+1)*10,$top['id']]);
        foreach ($rows as $child) if ((int)$child['submenu']>0 && $child['menu']===$top['menu']) DB::run($db,'UPDATE menu SET menu=? WHERE id=?',[($position+1)*10,$child['id']]);
    }
}
function saveWebsiteMenu(PDO $db,array $input): void
{
    $rows=websiteMenuRows($db,true);
    if (!hash_equals(structureRevision($rows),(string)($input['revision'] ?? ''))) throw new RuntimeException('The menu has changed. Reload it before saving.');
    $id=(int)($input['id'] ?? 0); $old=null;
    foreach ($rows as $row) if ((int)$row['id']===$id) $old=$row;
    if ($id && !$old) throw new RuntimeException('Menu link no longer exists.');
    if (($input['action'] ?? '')==='publication') {
        if (!$old || !in_array($input['published'] ?? '', ['Yes','No'],true)) throw new RuntimeException('Choose a menu item and publication status.');
        DB::run($db,'UPDATE menu SET showonweb=? WHERE id=?',[$input['published'],$id]);
        return;
    }
    $tops=array_values(array_filter($rows,static fn($r)=>(int)$r['submenu']===0));
    if (($input['action'] ?? '')==='move') {
        if (!$old) throw new RuntimeException('Choose a menu link.');
        if (!in_array($input['direction'] ?? '', ['up','down'],true)) throw new RuntimeException('Choose Move up or Move down.');
        $siblings=(int)$old['submenu']===0 ? $tops : array_values(array_filter($rows,static fn($r)=>(int)$r['submenu']>0 && $r['menu']===$old['menu']));
        $index=array_search($id,array_map('intval',array_column($siblings,'id')),true);
        $other=$index+(($input['direction'] ?? '')==='up' ? -1:1);
        if (isset($siblings[$other])) { [$siblings[$index],$siblings[$other]]=[$siblings[$other],$siblings[$index]];
            if ((int)$old['submenu']===0) orderWebsiteMenu($db,$rows,$siblings);
            else foreach($siblings as $n=>$r) DB::run($db,'UPDATE menu SET submenu=?,sort=? WHERE id=?',[($n+1)*10,($n+1)*10,$r['id']]);
        }
        return;
    }
    $title=structureText($input,'label',64); $page=(int)($input['page'] ?? 0);
    if (!DB::run($db,'SELECT id FROM pages WHERE id=? AND archived=0',[$page])->fetch()) throw new RuntimeException('Choose a page.');
    $parentId=(int)($input['parent'] ?? 0); $parent=null;
    foreach($tops as $top) if ((int)$top['id']===$parentId) $parent=$top;
    if ($parentId && (!$parent || $parentId===$id || $parent['isdropdown']!=='Yes' || $parent['type']!=='')) throw new RuntimeException('Choose a page dropdown as the parent.');
    $children=$old && (int)$old['submenu']===0 ? array_filter($rows,static fn($r)=>(int)$r['submenu']>0 && $r['menu']===$old['menu']) : [];
    if ($children && $parent) throw new RuntimeException('A dropdown with links must stay at the top level.');
    $mode=(string)($input['mode'] ?? 'link');
    if (!in_array($mode,['link','pages','blog','musicmix','video'],true)) throw new RuntimeException('Choose a menu type.');
    if ($children && $mode!=='pages') throw new RuntimeException('Keep this as a page dropdown while it contains links.');
    if ($parent && $mode!=='link') throw new RuntimeException('Dropdown links must be ordinary page links.');
    $group=$parent ? (int)$parent['menu'] : ($old && (int)$old['submenu']===0 ? (int)$old['menu'] : (max(array_merge([0],array_map('intval',array_column($rows,'menu'))))+10));
    $position=max(1,min(999,(int)($input['position'] ?? 999)));
    $sub=$parent ? $position*10 : 0;
    $values=[$title,$page,$group,$sub,$sub,$mode==='link'?'No':'Yes',in_array($mode,['blog','musicmix','video'],true)?$mode:'',($input['visible'] ?? '')==='Yes'?'Yes':'No'];
    if ($id) DB::run($db,'UPDATE menu SET title=?,page=?,menu=?,submenu=?,sort=?,isdropdown=?,type=?,showonweb=?,ismobile=\'Yes\',isdesktop=\'Yes\' WHERE id=?',array_merge($values,[$id]));
    else { DB::run($db,"INSERT INTO menu(title,page,menu,submenu,sort,isdropdown,type,showonweb,footercol) VALUES (?,?,?,?,?,?,?,?,0)",$values); $id=(int)$db->lastInsertId(); }
    $updated=websiteMenuRows($db);
    $siblings=array_values(array_filter($updated,static fn($r)=>(int)$r['id']!==$id && ($parent ? ((int)$r['submenu']>0 && (int)$r['menu']===$group) : (int)$r['submenu']===0)));
    $current=array_values(array_filter($updated,static fn($r)=>(int)$r['id']===$id))[0];
    array_splice($siblings,min($position-1,count($siblings)),0,[$current]);
    if (!$parent) orderWebsiteMenu($db,$updated,$siblings);
    else foreach($siblings as $n=>$r) DB::run($db,'UPDATE menu SET submenu=?,sort=? WHERE id=?',[($n+1)*10,($n+1)*10,$r['id']]);
}
/** Decode and re-encode uploaded photographs; never serve uploaded source bytes. */
function websiteHeaderUpload(array $upload, string $kind = 'header'): string
{
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException(in_array($upload['error'] ?? 0,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?'This image exceeds the server upload limit. Choose a smaller image.':'The image upload was interrupted. Please try again.');
    if (!is_uploaded_file($upload['tmp_name']) || $upload['size']>20*1024*1024) throw new RuntimeException('Choose an image up to 20 MB.');
    $info=@getimagesize($upload['tmp_name']);
    if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true) || $info[0]*$info[1]>24000000) throw new RuntimeException('Choose a JPEG, PNG or WebP photograph up to 24 million pixels.');
    $source=match($info[2]) { IMAGETYPE_JPEG=>@imagecreatefromjpeg($upload['tmp_name']),IMAGETYPE_PNG=>@imagecreatefrompng($upload['tmp_name']),IMAGETYPE_WEBP=>@imagecreatefromwebp($upload['tmp_name']) };
    if (!$source) throw new RuntimeException('This image could not be read.');
    $scale=min(1,($kind==='background'?2560:1600)/max($info[0],$info[1])); $width=max(1,(int)round($info[0]*$scale)); $height=max(1,(int)round($info[1]*$scale));
    $output=imagecreatetruecolor($width,$height); imagefill($output,0,0,imagecolorallocate($output,255,255,255));
    imagecopyresampled($output,$source,0,0,0,0,$width,$height,$info[0],$info[1]);
    $name='cms-'.($kind==='background'?'background':'header').'-'.bin2hex(random_bytes(16)).'.webp'; $path=__DIR__.'/../../filestore/images/content/'.$name;
    try { if (!imagewebp($output,$path,88)) throw new RuntimeException('The image could not be saved.'); chmod($path,0644); }
    catch(Throwable $error) { @unlink($path); throw $error; }
    finally { imagedestroy($source); imagedestroy($output); }
    return $name;
}
