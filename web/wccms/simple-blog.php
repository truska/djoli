<?php
ob_start();$pageType='';$simpleDashboard=true;$customcss='';
require 'setting/main-top-files.php';require 'controllers/simpleBlog.php';require_once __DIR__.'/../../private/CmsImages.php';
$level=(int)($USER->getUserRole()['level'] ?? -1);
if(!$user || !blogCan($conn,$level)){http_response_code(403);exit('You do not have permission to edit blogs.');}
$blogId=filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0;
$isNew=!$blogId && ($_GET['new'] ?? '')==='1';
if (($_GET['copy'] ?? '') === '1' || ($_POST['operation'] ?? '') === 'copy') { http_response_code(403); exit('Copying blogs is no longer available.'); }
if($isNew && !blogCan($conn,$level,'add')){http_response_code(403);exit('This blog action is not available for your account.');}
$blog=$blogId?DB::query('SELECT * FROM blog WHERE id=? AND archived=0',[$blogId])->fetch():($isNew?blankBlog():null);
if(!$blog){http_response_code(404);exit('Blog not found.');}
$imageKind='blog';$imageLibrary=new CmsImages($conn,null,$imageKind);$imageProfile=$imageLibrary->profile();
$_SESSION['simple_pages_csrf']=$_SESSION['simple_pages_csrf'] ?? bin2hex(random_bytes(32));
$revision=hash('sha256',json_encode($blog));$values=$blog;$error='';
$operationToken=is_string($_POST['operation_token'] ?? null)?$_POST['operation_token']:bin2hex(random_bytes(24));
$imageSnapshot=$imageLibrary->snapshot($blogId);$imageRevision=$imageSnapshot['revision'];
$imageDraft=$_POST['image_draft'] ?? '';
$context=is_string($imageDraft)?($_SESSION['image_drafts'][$imageDraft] ?? null):null;
if(!$context || ($context['kind'] ?? 'content')!=='blog' || (int)$context['section']!==$blogId || $context['created']<time()-86400){
    $imageDraft=bin2hex(random_bytes(24));$_SESSION['image_drafts'][$imageDraft]=['kind'=>'blog','section'=>$blogId,'page'=>0,'created'=>time()];
}
foreach($_SESSION['image_drafts'] as $token=>$context){if($context['created']<time()-86400)unset($_SESSION['image_drafts'][$token]);}
$imageItems=$imageLibrary->items($imageSnapshot);
$imageKeys=array_flip(['id','alt','caption','published','cover','coverOnly']);
$imageManifest=array_map(static fn($item)=>array_intersect_key($item,$imageKeys),$imageItems);
if($_SERVER['REQUEST_METHOD']==='POST'){
    foreach(['title','name','slug','date','text','text1','shorttext','video','showonweb','layout'] as $field){if(is_string($_POST[$field] ?? null))$values[$field]=$_POST[$field];}
    try{
        if(!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['simple_pages_csrf'],$_POST['csrf']))throw new RuntimeException('This request has expired. Your text is still shown below. Copy your changes before refreshing.');
        $operation=$_POST['operation'] ?? 'save';
        if($operation!=='save')throw new RuntimeException('This action is not available.');
        if(($isNew) && isset($_SESSION['simple_blog_creations'][$operationToken])){header('Location: simple-blog.php?id='.(int)$_SESSION['simple_blog_creations'][$operationToken]);exit;}
        if(!is_string($_POST['revision'] ?? null))throw new RuntimeException('The blog version was not received. Please reopen this blog.');
        if(!is_string($_POST['images_manifest'] ?? null) || strlen($_POST['images_manifest'])>100000 || !is_string($_POST['images_revision'] ?? null))throw new RuntimeException('The image selection was not received. Please reopen the blog.');
        $imageManifest=json_decode($_POST['images_manifest'],true,64,JSON_THROW_ON_ERROR);
        if(!is_array($imageManifest) || !array_is_list($imageManifest))throw new RuntimeException('The image selection is not valid.');
        $imageItems=$imageLibrary->editorItems($imageManifest,$imageSnapshot,$imageDraft,CmsImages::owner());
        $conn->beginTransaction();
        $destinationId=saveBlog($conn,$blogId,$_POST,$_POST['revision']);
        $imageLibrary->apply($blogId,$destinationId,$imageManifest,$_POST['images_revision'],$imageDraft,CmsImages::owner());
        $conn->commit();$imageLibrary->retainFiles();
        if($isNew){$_SESSION['simple_blog_creations'][$operationToken]=$destinationId;if(count($_SESSION['simple_blog_creations'])>50)array_shift($_SESSION['simple_blog_creations']);}
        $_SESSION['simple_blog_saved']=['id'=>$destinationId,'message'=>$isNew?'New blog saved.':'Saved.'];
        header('Location: simple-blog.php?id='.$destinationId);exit;
    }catch(Throwable $exception){
        if($conn->inTransaction())$conn->rollBack();$imageLibrary->discardFiles();
        $error=$exception instanceof RuntimeException && !($exception instanceof PDOException)?$exception->getMessage():'Your changes could not be saved. Your text is still shown below. Please try again.';
        if($exception instanceof PDOException)error_log('Simplified blog save failed: '.$exception->getCode());
        if(is_string($_POST['revision'] ?? null))$revision=$_POST['revision'];
        if(is_string($_POST['images_revision'] ?? null))$imageRevision=$_POST['images_revision'];
    }
}
if(!is_array($imageManifest) || !array_is_list($imageManifest))$imageManifest=array_map(static fn($item)=>array_intersect_key($item,$imageKeys),$imageItems);
$blogLayoutChoices=cmsBlogDetailLayouts($conn);
$saved=$_SESSION['simple_blog_saved'] ?? null;unset($_SESSION['simple_blog_saved']);
?>
<!doctype html><html lang="en"><head><?php include 'include/header-code.php'; ?>
<link rel="stylesheet" href="css/simple-pages.css?v=<?= filemtime(__DIR__.'/css/simple-pages.css') ?>">
<link rel="stylesheet" href="css/simple-section.css?v=<?= filemtime(__DIR__.'/css/simple-section.css') ?>">
<link rel="stylesheet" href="css/simple-blogs.css?v=<?= filemtime(__DIR__.'/css/simple-blogs.css') ?>">
</head><body><script>if(window.matchMedia('(min-width: 769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include 'include/header.php';include 'include/sidebar.php'; ?>
<section id="main-content"><section class="wrapper simple-pages section-editor">
<nav class="simple-toolbar" aria-label="Blog navigation"><a class="simple-button" href="simple-blogs.php#blog-<?= $blogId ?>"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back to blogs</a><a class="simple-button" href="dashboard.php"><i class="fa fa-home" aria-hidden="true"></i> Home</a><?php if($blogId && $blog['showonweb']==='Yes'): ?><a class="simple-button" href="/dj-oli-blog/<?= $blogId ?>/<?= blogEscape(rawurlencode($blog['slug'])) ?>" target="_blank" rel="noopener"><i class="fa fa-arrow-up-right-from-square" aria-hidden="true"></i> View blog</a><?php endif; ?><?php if($blogId): ?><a class="simple-button" href="/preview.php?type=blog&amp;id=<?= $blogId ?>" target="_blank" rel="noopener"><i class="fa fa-eye" aria-hidden="true"></i> Preview blog</a><?php else: ?><span class="simple-button is-disabled" aria-disabled="true">Save blog to preview</span><?php endif; ?></nav>
<p class="field-help">Preview opens the latest saved version in a new window. Save your changes first. Only authorised CMS editors can open it.</p>
<h1><?= $isNew?'New blog':'Edit blog' ?></h1><p class="editor-context"><?= blogEscape($blog['title'] ?: 'New blog') ?></p>
<?php if($saved && (int)$saved['id']===$blogId): ?><div class="message" role="status"><?= blogEscape($saved['message']) ?></div><?php endif; ?>
<?php if($error): ?><div class="message error" role="alert"><?= blogEscape($error) ?></div><?php endif; ?>
<p><?= $blog['showonweb']==='Yes'?'This blog is published. Saving updates it on the website.':'This blog is not published. You can publish it from Settings or the blog list.' ?></p>
<form id="section-edit-form" method="post">
<input type="hidden" name="csrf" value="<?= blogEscape($_SESSION['simple_pages_csrf']) ?>"><input type="hidden" name="revision" value="<?= blogEscape($revision) ?>"><input type="hidden" name="operation_token" value="<?= blogEscape($operationToken) ?>">
<div class="editor-tabs" role="tablist" aria-label="Blog editor"><button type="button" class="simple-button editor-tab" id="text-tab" role="tab" aria-selected="true" aria-controls="text-panel" tabindex="0"><i class="fa fa-align-left" aria-hidden="true"></i> Text</button><button type="button" class="simple-button editor-tab" id="settings-tab" role="tab" aria-selected="false" aria-controls="settings-panel" tabindex="-1"><i class="fa fa-gear" aria-hidden="true"></i> Settings</button><button type="button" class="simple-button editor-tab" id="image-tab" role="tab" aria-selected="false" aria-controls="image-panel" tabindex="-1"><i class="fa fa-image" aria-hidden="true"></i> Image</button></div>
<section id="text-panel" class="editor-tab-panel" role="tabpanel" aria-labelledby="text-tab">
<div class="editor-panel"><h2>Blog title and text</h2><label for="blog-title">Title</label><input id="blog-title" name="title" type="text" maxlength="64" required value="<?= blogEscape($values['title']) ?>"><label for="blog-text">Main text</label><textarea id="blog-text" class="section-richtext" name="text" rows="12"><?= blogEscape($values['text']) ?></textarea></div>
<div class="editor-panel"><h2>Additional text</h2><p class="field-help">Optional longer text displayed below the main content.</p><label for="blog-text1">Additional text</label><textarea id="blog-text1" class="section-richtext" name="text1" rows="10"><?= blogEscape($values['text1']) ?></textarea></div>
<div class="editor-panel"><h2>Summary</h2><label for="blog-shorttext">Summary (optional)</label><p class="field-help" id="summary-help">Used in the blog listing. Leave blank to use the opening text automatically.</p><textarea id="blog-shorttext" name="shorttext" rows="4" aria-describedby="summary-help"><?= blogEscape($values['shorttext']) ?></textarea></div>
<div class="editor-panel"><h2>Vimeo video (optional)</h2><label for="blog-video">Vimeo address</label><p class="field-help" id="video-help">Copy the video's address from Vimeo and paste it here. A video number also works. Leave blank for no video.</p><input id="blog-video" name="video" type="text" value="<?= blogEscape($values['video']) ?>" placeholder="https://vimeo.com/123456789" aria-describedby="video-help"></div>
</section>
<section id="settings-panel" class="editor-tab-panel" role="tabpanel" aria-labelledby="settings-tab" hidden>
<div class="editor-panel"><h2>Blog settings</h2><label for="blog-date">Blog date</label><p class="field-help" id="date-help">Controls the date shown and the order of blogs. Newest dates appear first.</p><input id="blog-date" name="date" type="date" required min="1000-01-01" max="9999-12-31" value="<?= blogEscape($values['date']) ?>" aria-describedby="date-help">
<label for="blog-published">Publication</label><select id="blog-published" name="showonweb"><option value="No" <?= $values['showonweb']==='No'?'selected':'' ?>>Not published</option><option value="Yes" <?= $values['showonweb']==='Yes'?'selected':'' ?>>Published</option></select>
<label for="blog-name">Internal name (optional)</label><p class="field-help" id="name-help">A name for finding this blog in the CMS. Leave blank to use the title.</p><input id="blog-name" name="name" type="text" maxlength="64" value="<?= blogEscape($values['name']) ?>" aria-describedby="name-help">
<label for="blog-slug">Blog address</label><p class="field-help" id="slug-help">The last part of the blog's web address. Leave blank to generate it from the title. Keeping the current value preserves existing links.</p><input id="blog-slug" name="slug" type="text" maxlength="64" value="<?= blogEscape($values['slug']) ?>" aria-describedby="slug-help" placeholder="Generated from the title if blank">
<label for="blog-layout">Layout</label><select id="blog-layout" name="layout"><?php foreach($blogLayoutChoices as $choice): ?><option value="<?= (int)$choice['id'] ?>" <?= (int)$values['layout']===(int)$choice['id']?'selected':'' ?>><?= blogEscape($choice['name']) ?></option><?php endforeach; ?></select><p class="field-help">Choose the layout for this blog. Other blogs keep their own layout.</p></div>
</section>
<?php include __DIR__.'/include/simple-image-panel.php'; ?>
<div class="section-save-dock"><span id="editor-save-status" role="status">Loading text editor…</span><button id="section-save" class="simple-button primary" type="submit" disabled><i class="fa fa-check" aria-hidden="true"></i> Save</button></div>
</form></section></section><?php include 'include/footer-code.php'; ?>
<script src="js/section-images.js?v=<?= filemtime(__DIR__.'/js/section-images.js') ?>"></script><script src="js/simple-section.js?v=<?= filemtime(__DIR__.'/js/simple-section.js') ?>"></script></section></body></html>
