<?php
// Buffer legacy include comments so authentication and POST redirects can send headers.
ob_start();
$pageType = '';
$simpleDashboard = true;
$customcss = '';
require 'setting/main-top-files.php';require_once 'controllers/simpleArchive.php';
require 'controllers/simplePages.php';
require 'controllers/siteStructure.php';
require_once __DIR__.'/../../private/CmsImages.php';
$pageImageLibrary = new CmsImages($conn);
$role = $USER->getUserRole();
$access = DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=8 AND m.url='recordViewv4.php' AND m.showonweb='Yes' AND r.level <= ? LIMIT 1", [(int)($role['level'] ?? -1)])->fetch();
if (!$user || !$access) {
    http_response_code(403);
    exit('You do not have permission to edit page content.');
}
$canAdd = (bool)DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=8 AND m.url='recordAddv4.php' AND m.showonweb='Yes' AND r.level<=? LIMIT 1", [(int)($role['level'] ?? -1)])->fetch();
function pageEscape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$pageId = filter_var($_GET['page'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$page = $pageId ? DB::query('SELECT * FROM pages WHERE id=? AND archived=0', [$pageId])->fetch() : null;
if ($pageId && !$page) { http_response_code(404); exit('Page not found.'); }
$_SESSION['simple_pages_csrf'] = $_SESSION['simple_pages_csrf'] ?? bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$page || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['simple_pages_csrf'], $_POST['csrf'])) {
            throw new RuntimeException('This request has expired. Refresh the page and try again.');
        }
        $sectionId = filter_input(INPUT_POST, 'section', FILTER_VALIDATE_INT);
        if (!$sectionId) {
            throw new RuntimeException('Please choose a section.');
        }
        $action = $_POST['action'] ?? 'move';
        $conn->beginTransaction();
        if ($action === 'publication') {
            if (!is_string($_POST['published'] ?? null)) {
                throw new RuntimeException('Please choose a publication status.');
            }
            setPageSectionPublication($conn, $pageId, $sectionId, $_POST['published']);
            $notice = $_POST['published'] === 'Yes' ? 'Section published.' : 'Section unpublished. Its content has been kept.';
        } elseif ($action === 'move') {
            if (!is_string($_POST['order'] ?? null) || !is_string($_POST['direction'] ?? null)) {
                throw new RuntimeException('Please choose a direction.');
            }
            movePageSection($conn, $pageId, $sectionId, $_POST['direction'], $_POST['order']);
            $notice = 'Section order saved.';
        } else {
            throw new RuntimeException('Please choose a section action.');
        }
        $conn->commit();
        $_SESSION['simple_pages_notice'] = $notice;
        header('Location: simple-pages.php?page=' . $pageId . '#section-' . $sectionId);
        exit;
    } catch (Throwable $exception) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        $error = $exception instanceof RuntimeException && !($exception instanceof PDOException)
            ? $exception->getMessage() : 'The change could not be saved. Please try again.';
        if ($exception instanceof PDOException) { error_log('Simple pages action failed: ' . $exception->getCode()); }
    }
}
$notice = $_SESSION['simple_pages_notice'] ?? '';
unset($_SESSION['simple_pages_notice']);
if ($page) {
    $sections = DB::query('SELECT c.*, l.name AS layout_name FROM content c LEFT JOIN layout l ON l.id=c.layout WHERE c.page=? AND c.archived=0 ORDER BY c.sort,c.id', [$pageId])->fetchAll();
    $order = hash('sha256', json_encode(array_map(static fn($row) => [(int)$row['id'], $row['sort']], $sections)));
} else {
    $pages = DB::query("SELECT p.*, (SELECT COUNT(*) FROM content c WHERE c.page=p.id AND c.archived=0) AS section_count, EXISTS(SELECT 1 FROM menu m WHERE m.page=p.id AND m.showonweb='Yes' AND m.archived=0) AS in_menu FROM pages p WHERE p.archived=0 ORDER BY p.sort,p.id")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include 'include/header-code.php'; ?>
<link rel="stylesheet" href="css/simple-pages.css?v=<?= filemtime(__DIR__ . '/css/simple-pages.css') ?>">
<style>button.dashboard-menu-toggle {margin-top:8px;margin-right:15px;padding:14px 20px;min-height:56px;border:2px solid #35404d;border-radius:6px;background:#fff;color:#263442;font-size:18px;cursor:pointer;} .dashboard-menu-toggle:focus-visible {outline:3px solid #174ea6;outline-offset:4px;}</style>
</head>
<body>
<script>if(window.matchMedia('(min-width: 769px)').matches) document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container">
<?php include 'include/header.php'; include 'include/sidebar.php'; ?>
<section id="main-content"><section class="wrapper simple-pages"><?php cmsArchiveNotice(); ?>
<nav class="simple-toolbar" aria-label="Page navigation">
<a class="simple-button" href="dashboard.php"><i class="fa fa-home" aria-hidden="true"></i> Home</a>
<?php if ($page): ?><a class="simple-button" href="simple-pages.php"><i class="fa fa-file-lines" aria-hidden="true"></i> All pages</a><?php endif; ?>
<?php if (!$page && structureAccess($role,4,'recordAddv4.php')): ?><a class="simple-button primary" href="simple-page.php"><i class="fa fa-plus" aria-hidden="true"></i> New page</a><?php endif; ?>
<?php if ($page && structureAccess($role,4,'recordViewv4.php')): ?><a class="simple-button" href="simple-page.php?id=<?= $pageId ?>">Page settings</a><?php endif; ?>

<?php if ($page && $canAdd): ?><a class="simple-button" href="simple-section.php?page=<?= $pageId ?>&amp;new=1"><i class="fa fa-plus" aria-hidden="true"></i> New section</a><?php endif; ?>
<?php if($page): ?><?= cmsArchiveButton('page',$page,'simple-pages.php',$page['name']) ?><?php endif; ?></nav>
<?php if ($notice): ?><div class="message" role="status"><?= pageEscape($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="message error" role="alert"><?= pageEscape($error) ?></div><?php endif; ?>
<?php if (!$page): ?>
<h1>Edit a page</h1><p>Choose a page to see its sections.</p>
<?php foreach ([true => 'Website pages', false => 'More pages'] as $main => $heading): ?>
<h2><?= $heading ?></h2><div class="page-grid">
<?php foreach ($pages as $item): if ((bool)($item['in_menu'] || ($item['showonweb']==='Yes' && (int)$item['section_count']>0)) !== (bool)$main) continue; ?>
<a class="simple-button page-choice" href="simple-pages.php?page=<?= (int)$item['id'] ?>"><i class="fa-solid <?= pageEscape(pageCardIcon($item)) ?> page-choice-icon" aria-hidden="true"></i><span><?= pageEscape($item['name']) ?><small><?= (int)$item['section_count'] ?> sections · <?= $item['showonweb']==='Yes' ? 'Published' : 'Not published' ?></small></span></a>
<?php endforeach; ?></div>
<?php endforeach; ?>
<?php else: ?>
<h1><?= pageEscape($page['name']) ?></h1>
<p><span class="status <?= $page['showonweb']==='Yes' ? '' : 'unpublished' ?>"><?= $page['showonweb']==='Yes' ? 'Published page' : 'Page marked not published' ?></span></p>
<p>Sections are listed in website order. Moving or publishing a section saves the change immediately.</p>
<p>Published sections on a published page change on the website when their order is saved.</p>
<?php if (!$sections): ?><p>This page has no content sections. It may use a special page layout.</p><?php endif; ?>
<ol class="section-list">
<?php foreach ($sections as $index => $section): ?>
<li class="section-card" id="section-<?= (int)$section['id'] ?>">
<div class="section-description">
<?php $sectionThumbnails = array_values(array_filter($pageImageLibrary->items($pageImageLibrary->snapshot((int)$section['id'])),static fn($image)=>$image['published'] && $image['url']!=='')); ?>
<?php if ($sectionThumbnails): ?><img src="<?= pageEscape($sectionThumbnails[0]['url']) ?>" alt=""><?php endif; ?>
<div><h2><?= $index+1 ?>. <?= pageEscape($section['heading'] ?: ($section['title'] ?: 'Untitled section')) ?></h2>
<p><?= pageEscape($section['layout_name'] ?: 'Unknown layout') ?> · <span class="status <?= $section['showonweb']==='Yes' ? '' : 'unpublished' ?>"><?= $section['showonweb']==='Yes' ? 'Published' : 'Not published' ?></span></p>
<?php $summary=html_entity_decode(strip_tags(preg_replace('/<\/(p|div)>|<br\s*\/?>/i', "\n", (string)$section['text'])), ENT_QUOTES, 'UTF-8'); ?>
<p class="section-summary"><?= pageEscape(mb_strimwidth(trim($summary),0,220,'…','UTF-8')) ?></p>
</div></div>
<div class="section-actions">
<div class="section-edit-actions">
<a class="simple-button primary" href="simple-section.php?page=<?= $pageId ?>&amp;section=<?= (int)$section['id'] ?>"><i class="fa fa-pen" aria-hidden="true"></i> Edit section <span class="sr-only"><?= $index+1 ?></span></a>
<?php foreach (['up'=>'Move up', 'down'=>'Move down'] as $direction=>$label): ?>
<form method="post" action="simple-pages.php?page=<?= $pageId ?>#section-<?= (int)$section['id'] ?>">
<input type="hidden" name="csrf" value="<?= pageEscape($_SESSION['simple_pages_csrf']) ?>"><input type="hidden" name="order" value="<?= pageEscape($order) ?>"><input type="hidden" name="section" value="<?= (int)$section['id'] ?>"><input type="hidden" name="direction" value="<?= $direction ?>">
<button class="simple-button" type="submit" <?= ($direction==='up' && $index===0) || ($direction==='down' && $index===count($sections)-1) ? 'disabled' : '' ?>><i class="fa fa-arrow-<?= $direction ?>" aria-hidden="true"></i> <?= $label ?><span class="sr-only"> section <?= $index+1 ?></span></button>
</form>
<?php endforeach; ?>
<?php $isPublished = $section['showonweb'] === 'Yes'; ?>
<form method="post" action="simple-pages.php?page=<?= $pageId ?>#section-<?= (int)$section['id'] ?>">
<input type="hidden" name="csrf" value="<?= pageEscape($_SESSION['simple_pages_csrf']) ?>">
<input type="hidden" name="action" value="publication">
<input type="hidden" name="section" value="<?= (int)$section['id'] ?>">
<input type="hidden" name="published" value="<?= $isPublished ? 'No' : 'Yes' ?>">
<button type="submit" class="simple-button publication-toggle <?= $isPublished ? 'is-published' : 'is-unpublished' ?>" aria-label="<?= $isPublished ? 'Unpublish' : 'Publish' ?> section <?= $index+1 ?>: <?= pageEscape($section['heading'] ?: ($section['title'] ?: 'Untitled section')) ?>">
<i class="fa <?= $isPublished ? 'fa-eye' : 'fa-eye-slash' ?>" aria-hidden="true"></i>
<span><?= $isPublished ? 'Published' : 'Not published' ?><small><?= $isPublished ? 'Click to unpublish' : 'Click to publish' ?></small></span>
</button>
</form><?= cmsArchiveButton('section',$section,'simple-pages.php?page='.$pageId,$section['heading'] ?: $section['title']) ?>
</div>
</div></li>
<?php endforeach; ?></ol>

<?php endif; ?>
</section></section>
<?php include 'include/footer-code.php'; ?>
<script>
(function(){var toggle=document.querySelector('.dashboard-menu-toggle');if(!toggle)return;function update(){var collapsed=window.matchMedia('(min-width: 769px)').matches ? document.body.classList.contains('is-sidebar-nav-open') : !document.body.classList.contains('is-sidebar-nav-open');toggle.setAttribute('aria-expanded',String(!collapsed));toggle.querySelector('span').textContent=collapsed?'Show menu':'Hide menu';}toggle.addEventListener('click',update);window.addEventListener('resize',update);update();})();
</script>
</section></body></html>
