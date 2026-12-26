<?php
if (empty($menuScreen) && ($_GET['tab'] ?? '') === 'menu') {
    $query=$_GET; unset($query['tab']); header('Location: simple-menu.php'.($query?'?'.http_build_query($query):''),true,303); exit;
}
ob_start(); $pageType=''; $simpleDashboard=true; $customcss='';
require 'setting/main-top-files.php';require_once 'controllers/simpleArchive.php'; require 'controllers/siteStructure.php';
$settingsFeature=!empty($menuScreen)?'menu':(!empty($designScreen)?'design':'settings');
if (!CmsAccess::allowed($conn,$user,$settingsFeature)) { http_response_code(403); exit('You do not have permission to manage website settings.'); }
function settingsEscape($v): string { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
$tab=!empty($menuScreen)?'menu':(!empty($designScreen)?(($_GET['tab'] ?? '')==='background'?'background':'header'):'global');
$menuRoute='simple-menu.php';
require_once __DIR__.'/../../private/SiteImageLibrary.php';
$imageLibrary=new SiteImageLibrary($conn);$imageLibrary->ensureRows();
$_SESSION['structure_csrf'] ??= bin2hex(random_bytes(32));
$error='';$createdImages=[];$protectLast=false;
$isJson=($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')==='XMLHttpRequest';
$imageSettings=in_array($tab,['header','background'],true)?$imageLibrary->read($tab):[];
$globalValues=siteGlobalSettings($conn);
$rows=websiteMenuRows($conn); $menuRevision=structureRevision($rows);
$editId=max(0,(int)($_GET['edit'] ?? 0)); $edit=null;
foreach($rows as $row) if((int)$row['id']===$editId)$edit=$row;
if($editId && !$edit) {http_response_code(404);exit('Menu link not found.');}
$menuValues=['id'=>$editId,'label'=>$edit['title'] ?? '', 'page'=>$edit['page'] ?? max(0,(int)($_GET['page'] ?? 0)),'parent'=>0,'position'=>count($rows)+1,'mode'=>'link','visible'=>$edit['showonweb'] ?? 'No'];
if($edit){
    $siblings=array_values(array_filter($rows,static fn($r)=>(int)$edit['submenu']===0 ? (int)$r['submenu']===0 : ((int)$r['submenu']>0 && $r['menu']===$edit['menu'])));
    $menuValues['position']=array_search($editId,array_map('intval',array_column($siblings,'id')),true)+1;
    $menuValues['mode']=$edit['isdropdown']==='Yes'?($edit['type']?:'pages'):'link';
    if((int)$edit['submenu']>0)foreach($rows as $r)if((int)$r['submenu']===0 && $r['menu']===$edit['menu'])$menuValues['parent']=$r['id'];
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(!is_string($_POST['csrf'] ?? null)||!hash_equals($_SESSION['structure_csrf'],$_POST['csrf']))throw new RuntimeException('This request expired, or the upload is larger than the server limit. Refresh and select fewer images.');
        $conn->beginTransaction();
        if(in_array($tab,['header','background'],true)){
            $uploads=[];
            if(($_POST['action'] ?? '')==='upload'){
                $files=$_FILES['images'] ?? [];
                $names=$files['name'] ?? [];
                if(!is_array($names) || count($names)>SiteImageLibrary::MAX_IMAGES)throw new RuntimeException('Choose up to '.SiteImageLibrary::MAX_IMAGES.' images at a time.');
                foreach($names as $n=>$name){
                    $file=['name'=>$name,'tmp_name'=>$files['tmp_name'][$n] ?? '', 'size'=>$files['size'][$n] ?? 0,'error'=>$files['error'][$n] ?? UPLOAD_ERR_NO_FILE];
                    if($file['error']===UPLOAD_ERR_NO_FILE)continue;
                    if(!is_string($name)||!is_string($file['tmp_name']))throw new RuntimeException('Choose valid image files.');
                    $newImage=websiteHeaderUpload($file,$tab);$createdImages[]=$newImage;
                    $uploads[]=['id'=>bin2hex(random_bytes(12)),'file'=>$newImage,'name'=>mb_substr(basename($name),0,180),'alt'=>'','published'=>true];
                }
            }
            $imageSettings=$imageLibrary->apply($tab,$_POST,$uploads);
        }elseif($tab==='global')$imageLibrary->saveGlobal($_POST);
        else saveWebsiteMenu($conn,$_POST);
        $conn->commit();
        if($isJson){$_SESSION['site_settings_notice']='Images uploaded.';ob_clean();header('Content-Type: application/json');echo json_encode(['revision'=>SiteImageLibrary::revision($imageSettings)]);exit;}
        $_SESSION['site_settings_notice']=$tab==='menu'?'Menu saved.':($tab==='global'?'Global settings saved.':'Image settings saved.');
        $redirect=$tab==='menu'?$menuRoute.(!empty($_POST['id'])?'#menu-'.(int)$_POST['id']:''):($tab==='global'?'simple-settings.php':'simple-design.php?tab='.$tab);
        header('Location: '.$redirect,true,303);exit;
    }catch(Throwable $e){
        if($conn->inTransaction())$conn->rollBack();
        foreach($createdImages as $createdImage)@unlink(__DIR__.'/../filestore/images/content/'.$createdImage);
        $protectLast=$e instanceof SiteImageLastRequired;
        $error=$e instanceof RuntimeException && !$e instanceof PDOException?$e->getMessage():'The settings could not be saved. Please try again.';
        if($isJson){ob_clean();http_response_code(422);header('Content-Type: application/json');echo json_encode(['error'=>$error,'protectLast'=>$protectLast]);exit;}
        if(in_array($tab,['header','background'],true))$imageSettings=$imageLibrary->read($tab);
        elseif($tab==='global')$globalValues=array_intersect_key($_POST,$globalValues)+$globalValues;
        elseif(!in_array($_POST['action'] ?? '', ['move','publication'],true)){$menuValues=array_intersect_key($_POST,$menuValues)+$menuValues;$menuRevision=(string)($_POST['revision'] ?? '');}
    }
}
$notice=$_SESSION['site_settings_notice'] ?? '';unset($_SESSION['site_settings_notice']);
$pages=DB::query("SELECT id,name,showonweb FROM pages WHERE archived=0 AND showincms=1 AND showonweb='Yes' ORDER BY name,id")->fetchAll();
$csrf=settingsEscape($_SESSION['structure_csrf']);
?>
<!DOCTYPE html><html lang="en"><head><?php include 'include/header-code.php'; ?><link rel="stylesheet" href="css/simple-pages.css"><link rel="stylesheet" href="css/site-settings.css?v=<?= filemtime(__DIR__.'/css/site-settings.css') ?>"></head><body>
<script>if(matchMedia('(min-width:769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include 'include/header.php';include 'include/sidebar.php';?><section id="main-content"><section class="wrapper simple-pages site-settings"><?php cmsArchiveNotice(); ?>
<div class="settings-heading"><h1><?= $tab==='menu'?'Menu':($tab==='global'?'Settings':'Global Design') ?></h1><nav class="simple-toolbar"><a class="simple-button" href="dashboard.php">Home</a><?php if($tab==='menu'): ?><a class="simple-button primary" href="simple-menu.php?new=1#menu-editor"><i class="fa fa-plus" aria-hidden="true"></i> New menu item</a><?php endif; ?></nav></div>

<?php if($notice):?><div class="message" role="status"><?= settingsEscape($notice) ?></div><?php endif;?>
<?php if($error):?><div class="message error" role="alert"><?= settingsEscape($error) ?></div><?php endif;?>
<?php if($tab==='global'): ?>
<nav class="settings-tabs" aria-label="Settings tabs"><a class="simple-button" href="simple-settings.php" aria-current="page">Global</a></nav>
<h2>Global details</h2><p>Contact details, links and the tagline used across the website.</p>
<p>Leave a field blank if you do not want it shown on the website.</p>
<form method="post" class="settings-form">
<input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape(SiteImageLibrary::revision(siteGlobalSettings($conn))) ?>">
<div class="settings-grid">
<label>Email address<input type="email" name="email" maxlength="254" value="<?= settingsEscape($globalValues['email']) ?>"><small>The public contact email shown in the header and footer.</small></label>
<label>Mailing list sign-up URL<input name="signup_url" maxlength="2048" value="<?= settingsEscape($globalValues['signup_url']) ?>"><small>Use a full web address or /signup. Leave blank to hide the mailing list link.</small></label>
<label>Facebook page URL<input type="url" name="facebook_url" maxlength="2048" value="<?= settingsEscape($globalValues['facebook_url']) ?>"><small>Leave blank to hide the Facebook link.</small></label>
<label>Tagline<input name="tagline" maxlength="160" value="<?= settingsEscape($globalValues['tagline']) ?>"><small>Leave blank to hide the tagline under the logo.</small></label>
</div>
<h3>Address</h3>
<div class="settings-grid">
<label>Address 1<input name="address1" maxlength="160" autocomplete="address-line1" value="<?= settingsEscape($globalValues['address1']) ?>"></label>
<label>Address 2<input name="address2" maxlength="160" autocomplete="address-line2" value="<?= settingsEscape($globalValues['address2']) ?>"></label>
<label>Town<input name="town" maxlength="96" autocomplete="address-level2" value="<?= settingsEscape($globalValues['town']) ?>"></label>
<label>County<input name="county" maxlength="96" autocomplete="address-level1" value="<?= settingsEscape($globalValues['county']) ?>"></label>
<label>Postcode<input name="postcode" maxlength="32" autocomplete="postal-code" value="<?= settingsEscape($globalValues['postcode']) ?>"></label>
</div><button class="simple-button primary" type="submit">Save global settings</button></form>
<?php elseif(in_array($tab,['header','background'],true)): ?>
<?php include __DIR__.'/include/settings-images.php'; ?>
<?php else:?>
<p>Items are shown in website order. Move up and Move down stay within the current level. Moving a top-level dropdown also moves its links.</p>
<ol class="menu-settings-list">
<?php foreach($rows as $row):$child=(int)$row['submenu']>0;$siblings=array_values(array_filter($rows,static fn($r)=>$child?((int)$r['submenu']>0 && $r['menu']===$row['menu']):(int)$r['submenu']===0));$index=array_search((int)$row['id'],array_map('intval',array_column($siblings,'id')),true);?>
<?php $published=$row['showonweb']==='Yes'; $parentTitle='';if($child)foreach($rows as $parentRow)if((int)$parentRow['submenu']===0 && $parentRow['menu']===$row['menu'])$parentTitle=$parentRow['title']; ?>
<li id="menu-<?= (int)$row['id'] ?>" class="section-card <?= $child?'is-child':'' ?>">
<div class="section-description"><div><h2><?= $index+1 ?>. <?= settingsEscape($row['title']) ?></h2><p><?= $child?'Level 2 · Under '.settingsEscape($parentTitle):'Level 1 · Top level' ?><?= $row['isdropdown']==='Yes'?' · Dropdown':'' ?> · <span class="status <?= $published?'':'unpublished' ?>"><?= $published?'Published':'Not published' ?></span></p></div></div>
<div class="section-actions"><div class="section-edit-actions">
<a class="simple-button primary" href="simple-menu.php?edit=<?= (int)$row['id'] ?>#menu-editor"><i class="fa fa-pen" aria-hidden="true"></i> Edit item <span class="sr-only"><?= settingsEscape($row['title']) ?></span></a>
<?php foreach(['up'=>'Move up','down'=>'Move down'] as $direction=>$label):?><form method="post" action="simple-menu.php#menu-<?= (int)$row['id'] ?>"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape(structureRevision($rows)) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="move"><input type="hidden" name="direction" value="<?= $direction ?>"><button class="simple-button" <?= ($direction==='up' && $index===0)||($direction==='down' && $index===count($siblings)-1)?'disabled':'' ?> aria-label="<?= $label ?>: <?= settingsEscape($row['title']) ?>"><i class="fa fa-arrow-<?= $direction ?>" aria-hidden="true"></i> <?= $label ?></button></form><?php endforeach;?>
<form method="post" action="simple-menu.php#menu-<?= (int)$row['id'] ?>"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape(structureRevision($rows)) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="publication"><input type="hidden" name="published" value="<?= $published?'No':'Yes' ?>"><button class="simple-button publication-toggle <?= $published?'is-published':'is-unpublished' ?>" aria-label="<?= $published?'Unpublish':'Publish' ?> menu item: <?= settingsEscape($row['title']) ?>"><i class="fa <?= $published?'fa-eye':'fa-eye-slash' ?>" aria-hidden="true"></i><span><?= $published?'Published':'Not published' ?><small><?= $published?'Click to unpublish':'Click to publish' ?></small></span></button></form><?= cmsArchiveButton('menu',$row,'simple-menu.php',$row['title']) ?>
</div></div></li>
<?php endforeach;?></ol>
<?php if($editId || isset($_GET['new']) || ($error && !in_array($_POST['action'] ?? '',['move','publication'],true))): ?>
<form method="post" class="settings-form" id="menu-editor"><h2><?= $editId?'Edit menu link':'Add a menu link' ?></h2>
<input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape($menuRevision) ?>"><input type="hidden" name="id" value="<?= (int)$menuValues['id'] ?>">
<div class="settings-grid"><label>Label<input name="label" required maxlength="64" value="<?= settingsEscape($menuValues['label']) ?>"></label>
<label>Page<select name="page" required><option value="">Choose a page</option><?php foreach($pages as $p):?><option value="<?= (int)$p['id'] ?>" <?= (int)$menuValues['page']===(int)$p['id']?'selected':'' ?>><?= settingsEscape($p['name']) ?><?= $p['showonweb']==='Yes'?'':' (not published)' ?></option><?php endforeach;?></select></label>
<label>Place under<select name="parent"><option value="0">Top level</option><?php foreach($rows as $r):if((int)$r['submenu']!==0 || $r['isdropdown']!=='Yes' || $r['type']!=='' || (int)$r['id']===$editId)continue;?><option value="<?= (int)$r['id'] ?>" <?= (int)$menuValues['parent']===(int)$r['id']?'selected':'' ?>><?= settingsEscape($r['title']) ?></option><?php endforeach;?></select></label>
<input type="hidden" name="position" value="<?= (int)$menuValues['position'] ?>">
<label>Menu type<select name="mode"><?php foreach(['link'=>'Page link','pages'=>'Dropdown of page links','blog'=>'Automatic recent blogs','musicmix'=>'Automatic recent mixes','video'=>'Automatic recent videos'] as $key=>$label):?><option value="<?= $key ?>" <?= $menuValues['mode']===$key?'selected':'' ?>><?= $label ?></option><?php endforeach;?></select></label>
<label>Visibility<select name="visible"><option value="No" <?= $menuValues['visible']==='No'?'selected':'' ?>>Hidden</option><option value="Yes" <?= $menuValues['visible']==='Yes'?'selected':'' ?>>Shown in menu</option></select></label></div>
<button class="simple-button primary" type="submit">Save menu link</button><?php if($editId):?> <a class="simple-button" href="simple-menu.php">Back to menu</a><?php endif;?></form>
<?php endif; ?>
<?php endif;?></section></section><?php include 'include/footer-code.php';?></section></body></html>
