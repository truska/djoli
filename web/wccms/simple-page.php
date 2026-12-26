<?php
ob_start(); $pageType=''; $simpleDashboard=true; $customcss='';
require 'setting/main-top-files.php';require_once 'controllers/simpleArchive.php'; require 'controllers/siteStructure.php';
$role=$USER->getUserRole(); $id=max(0,(int)($_GET['id'] ?? 0));
if (!$user || !structureAccess($role,4,$id?'recordViewv4.php':'recordAddv4.php')) { http_response_code(403); exit('You do not have permission to manage pages.'); }
function structureEscape($v): string { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
$page=$id ? DB::query('SELECT * FROM pages WHERE id=? AND archived=0',[$id])->fetch() : null;
if ($id && !$page) { http_response_code(404); exit('Page not found.'); }
$_SESSION['structure_csrf'] ??= bin2hex(random_bytes(32)); $error='';
$values=$page ? ['name'=>$page['name'],'slug'=>$page['slug'],'browser_title'=>$page['titletag'],'description'=>$page['metadescription'],'published'=>$page['showonweb']] : ['name'=>'','slug'=>'','browser_title'=>'','description'=>'','published'=>'No'];
$revision=$page ? structureRevision($page):'';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $values=array_intersect_key($_POST,$values)+$values; $revision=(string)($_POST['revision'] ?? '');
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['structure_csrf'],$_POST['csrf'])) throw new RuntimeException('This request expired. Refresh the page and try again.');
        $conn->beginTransaction(); $saved=saveWebsitePage($conn,$id,$_POST); $conn->commit();
        $_SESSION['simple_pages_notice']=$id?'Page settings saved.':'Page created. Add its content sections, then publish it when ready.';
        header('Location: simple-pages.php?page='.$saved); exit;
    } catch(Throwable $e) { if($conn->inTransaction())$conn->rollBack(); $error=$e instanceof RuntimeException && !$e instanceof PDOException?$e->getMessage():'The page could not be saved. Please try again.'; }
}
?>
<!DOCTYPE html><html lang="en"><head><?php include 'include/header-code.php'; ?><link rel="stylesheet" href="css/simple-pages.css"><link rel="stylesheet" href="css/site-settings.css"></head><body>
<script>if(matchMedia('(min-width:769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include 'include/header.php'; include 'include/sidebar.php'; ?><section id="main-content"><section class="wrapper simple-pages site-settings"><?php cmsArchiveNotice(); ?>
<div class="settings-heading"><h1><?= $id?'Page settings':'New page' ?></h1><nav class="simple-toolbar"><a class="simple-button" href="simple-pages.php<?= $id?'?page='.$id:'' ?>"><?= $id?'Page content':'All pages' ?></a></nav></div>
<?php if($error): ?><div class="message error" role="alert"><?= structureEscape($error) ?></div><?php endif; ?>
<?php if(!$id): ?><p>Create the page here, then add its content sections. Menu items are managed separately from the dashboard.</p><?php endif; ?>
<form method="post" class="settings-form">
<input type="hidden" name="csrf" value="<?= structureEscape($_SESSION['structure_csrf']) ?>"><input type="hidden" name="revision" value="<?= structureEscape($revision) ?>">
<div class="settings-grid"><label>Page name<input name="name" required maxlength="56" value="<?= structureEscape($values['name']) ?>"></label>
<label>Page address <small>Letters, numbers and hyphens, for example contact-us.</small><input name="slug" required maxlength="64" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?= structureEscape($values['slug']) ?>"></label>
<label>Browser title <small>Optional title for browser tabs and search results.</small><input name="browser_title" maxlength="256" value="<?= structureEscape($values['browser_title']) ?>"></label>
<label>Publication<select name="published"><option value="No" <?= $values['published']==='No'?'selected':'' ?>>Not published</option><option value="Yes" <?= $values['published']==='Yes'?'selected':'' ?>>Published</option></select></label>
</div><label>Search description <small>Optional summary for search engines.</small><textarea name="description" maxlength="256" rows="3"><?= structureEscape($values['description']) ?></textarea></label>
<button class="simple-button primary" type="submit"><?= $id?'Save page settings':'Create page and add content' ?></button>
</form><?php if($page): ?><?= cmsArchiveButton('page',$page,'simple-pages.php',$page['name']) ?><?php endif; ?></section></section><?php include 'include/footer-code.php'; ?></section></body></html>
