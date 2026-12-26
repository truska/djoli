<?php
if (empty($menuScreen) && ($_GET['tab'] ?? '') === 'menu') {
    $query=$_GET; unset($query['tab']); header('Location: simple-menu.php'.($query?'?'.http_build_query($query):''),true,303); exit;
}
ob_start(); $pageType=''; $simpleDashboard=true; $customcss='';
require 'setting/main-top-files.php';require_once 'controllers/simpleArchive.php'; require 'controllers/siteStructure.php';
if (!$user || !structureAccess($USER->getUserRole(),2,'recordPreferences.php')) { http_response_code(403); exit('You do not have permission to manage website settings.'); }
function settingsEscape($v): string { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
$tab=!empty($menuScreen)?'menu':'header';
$menuRoute='simple-menu.php';
$_SESSION['structure_csrf'] ??= bin2hex(random_bytes(32)); $error=''; $newImage='';
$header=siteHeaderSettings($conn); $headerRevision=structureRevision($header);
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
        if(!is_string($_POST['csrf'] ?? null)||!hash_equals($_SESSION['structure_csrf'],$_POST['csrf']))throw new RuntimeException('This request expired. Refresh the page and try again.');
        $conn->beginTransaction();
        if($tab==='header'){
            $current=siteHeaderSettings($conn,true);
            if(!hash_equals(structureRevision($current),(string)($_POST['revision'] ?? '')))throw new RuntimeException('The header has changed. Reload it before saving.');
            $header=$current; $header['tagline']=structureText($_POST,'tagline',160,false); $header['alt']=structureText($_POST,'image_description',256,false);
            if(($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){ $newImage=websiteHeaderUpload($_FILES['image']);$header['image']=$newImage; }
            if(($_POST['reset_image'] ?? '')==='Yes' && !$newImage)$header['image']='';
            DB::run($conn,"UPDATE cms_site_settings SET value=? WHERE name='header'",[json_encode($header,JSON_UNESCAPED_UNICODE)]);
        }else saveWebsiteMenu($conn,$_POST);
        $conn->commit(); $_SESSION['site_settings_notice']=$tab==='header'?'Header saved.':'Menu saved.';
        header('Location: '.($tab==='menu'?$menuRoute.(!empty($_POST['id'])?'#menu-'.(int)$_POST['id']:''):'simple-settings.php'));exit;
    }catch(Throwable $e){
        if($conn->inTransaction())$conn->rollBack();
        if($newImage)@unlink(__DIR__.'/../filestore/images/content/'.$newImage);
        $error=$e instanceof RuntimeException && !$e instanceof PDOException?$e->getMessage():'The settings could not be saved. Please try again.';
        if($tab==='header'){$header['tagline']=(string)($_POST['tagline'] ?? $header['tagline']);$header['alt']=(string)($_POST['image_description'] ?? $header['alt']);$header['image']=siteHeaderSettings($conn)['image'];$headerRevision=(string)($_POST['revision'] ?? '');}
        elseif(!in_array($_POST['action'] ?? '', ['move','publication'],true)){$menuValues=array_intersect_key($_POST,$menuValues)+$menuValues;$menuRevision=(string)($_POST['revision'] ?? '');}
    }
}
$notice=$_SESSION['site_settings_notice'] ?? '';unset($_SESSION['site_settings_notice']);
$pages=DB::query("SELECT id,name,showonweb FROM pages WHERE archived=0 AND showincms=1 AND showonweb='Yes' ORDER BY name,id")->fetchAll();
$csrf=settingsEscape($_SESSION['structure_csrf']);
?>
<!DOCTYPE html><html lang="en"><head><?php include 'include/header-code.php'; ?><link rel="stylesheet" href="css/simple-pages.css"><link rel="stylesheet" href="css/site-settings.css"></head><body>
<script>if(matchMedia('(min-width:769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include 'include/header.php';include 'include/sidebar.php';?><section id="main-content"><section class="wrapper simple-pages site-settings"><?php cmsArchiveNotice(); ?>
<div class="settings-heading"><h1><?= $tab==='menu'?'Menu':'Website settings' ?></h1><nav class="simple-toolbar"><a class="simple-button" href="dashboard.php">Home</a><?php if($tab==='menu'): ?><a class="simple-button primary" href="simple-menu.php?new=1#menu-editor"><i class="fa fa-plus" aria-hidden="true"></i> New menu item</a><?php endif; ?></nav></div>

<?php if($notice):?><div class="message" role="status"><?= settingsEscape($notice) ?></div><?php endif;?>
<?php if($error):?><div class="message error" role="alert"><?= settingsEscape($error) ?></div><?php endif;?>
<?php if($tab==='header'):?>
<h2>Header photo and tagline</h2><p>Changes apply across the website when you save.</p>
<form method="post" enctype="multipart/form-data" class="settings-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape($headerRevision) ?>">
<img class="header-settings-preview" src="../filestore/images/content/<?= settingsEscape($header['image']?:'dj-oli-header-profile-a.jpg') ?>" alt="Current header photograph">
<label>Tagline<input name="tagline" maxlength="160" value="<?= settingsEscape($header['tagline']) ?>"><small>Leave blank to hide the tagline.</small></label>
<div class="settings-grid"><label>Replace header photo<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPEG, PNG or WebP, up to 20 MB and 24 million pixels. A landscape photo works best; the website adds the shape and border.</small></label>
<label>Image description<input name="image_description" maxlength="256" value="<?= settingsEscape($header['alt']) ?>"><small>Describe the photo for people using screen readers. Leave blank to use the website name.</small></label></div>
<?php if($header['image']):?><label>Header photo<select name="reset_image"><option value="No">Keep current photo (or use the replacement above)</option><option value="Yes">Restore original photo</option></select></label><?php endif;?>
<button class="simple-button primary" type="submit">Save header</button></form>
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
