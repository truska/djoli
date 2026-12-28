<?php
ob_start();
$pageType = ''; $simpleDashboard = true; $customcss = '';
require 'setting/main-top-files.php';require_once 'controllers/simpleArchive.php';
require 'controllers/simpleAnnouncements.php';
require_once __DIR__.'/controllers/listPagination.php';
$role = $USER->getUserRole();
$access = DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=28 AND m.url='recordViewv4.php' AND m.showonweb='Yes' AND m.archived=0 AND r.level<=? LIMIT 1", [(int)($role['level'] ?? -1)])->fetch();
if (!$user || !$access) { http_response_code(403); exit('You do not have permission to manage announcements.'); }
function announcementEscape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 0;
$type = ($_GET['type'] ?? 'announcement') === 'super' ? 'super' : 'announcement';
$isNew = !$id && ($_GET['new'] ?? '') === '1';
$record = $id ? DB::query("SELECT * FROM announcement WHERE id=? AND archived=0", [$id])->fetch() : null;
if ($id && !$record) { http_response_code(404); exit('Announcement not found.'); }
$type = $record ? $record['announcement_type'] : $type;
$label = $type === 'super' ? 'Super Announcement' : 'Announcement';
$listPage=max(1,(int)filter_var($_GET['p'] ?? 1,FILTER_VALIDATE_INT));
$baseListUrl = 'simple-announcements.php?type='.$type;
$listUrl = $baseListUrl.'&p='.$listPage;
$editing = $isNew || (bool)$record;
$values = $record ?: ['heading'=>'','shortheading'=>'','text'=>'','bgcolor'=>'#000000','textcolor'=>'#ffffff','showfrom'=>date('Y-m-d'),'showto'=>date('Y-m-d', strtotime('+1 year')),'status'=>'hide','showonweb'=>'No','sort'=>'0'];
$revision = $record ? hash('sha256', json_encode($record)) : '';
$_SESSION['simple_announcements_csrf'] = $_SESSION['simple_announcements_csrf'] ?? bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($values) as $key) { if (isset($_POST[$key]) && is_string($_POST[$key])) { $values[$key] = $_POST[$key]; } }
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['simple_announcements_csrf'], $_POST['csrf'])) { throw new RuntimeException($editing?'This request has expired. Copy your text and refresh the page.':'This request has expired. Refresh the list and try again.'); }
        if (!$editing && ($_POST['action'] ?? '') === 'publication') {
            $target = filter_var($_POST['announcement_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if (!$target || !is_string($_POST['published'] ?? null)) throw new RuntimeException('Please choose an announcement and publication status.');
            $conn->beginTransaction();
            publishAnnouncement($conn,$target,$_POST['published'],$type);
            $conn->commit();
            $_SESSION['simple_announcements_notice'] = $label.($_POST['published']==='Yes'?' published.':' unpublished.');
            header('Location: '.$listUrl.'#announcement-'.$target); exit;
        }
        if (!$editing) throw new RuntimeException('Please choose an announcement to edit.');
        if (!is_string($_POST['revision'] ?? null)) { throw new RuntimeException('Please reopen this announcement.'); }
        $conn->beginTransaction();
        $destination = saveAnnouncement($conn, $id, $_POST, $_POST['revision'], $type);
        $conn->commit();
        $_SESSION['simple_announcements_notice'] = $label.' saved.';
        header('Location: '.$listUrl.'&id='.$destination); exit;
    } catch (Throwable $exception) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        $error = $exception instanceof RuntimeException && !($exception instanceof PDOException) ? $exception->getMessage() : ($editing?'The announcement could not be saved. Your text is still shown below.':'The announcement status could not be updated. Please try again.');
        if ($exception instanceof PDOException) { error_log('Super Announcement save failed: '.$exception->getCode()); }
        if (is_string($_POST['revision'] ?? null)) { $revision = $_POST['revision']; }
    }
}
$notice = $_SESSION['simple_announcements_notice'] ?? ''; unset($_SESSION['simple_announcements_notice']);
$announcements=[];
if (!$editing) {
    $listState=announcementListState($conn,$type,$listPage);
    $listPage=$listState['page'];
    $listUrl=$baseListUrl.'&p='.$listPage;
    $announcements=$listState['items'];
}
?>
<!DOCTYPE html><html lang="en"><head>
<?php include 'include/header-code.php'; ?>
<link rel="stylesheet" href="css/simple-pages.css?v=<?= filemtime(__DIR__.'/css/simple-pages.css') ?>">
<link rel="stylesheet" href="css/simple-section.css?v=<?= filemtime(__DIR__.'/css/simple-section.css') ?>">
<style>.section-editor input[type=date]{min-height:52px;padding:12px;font-size:18px;max-width:100%;border:1px solid #7a8995;border-radius:5px}.section-editor input[type=color]{display:block;width:100px;height:56px}.announcement-text{min-height:220px}.section-card h2{overflow-wrap:anywhere}.section-edit-actions form{margin:0}.section-card{scroll-margin-top:120px}</style>
</head><body>
<script>if(window.matchMedia('(min-width: 769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container">
<?php include 'include/header.php'; include 'include/sidebar.php'; ?>
<section id="main-content"><section class="wrapper simple-pages <?= $editing?'section-editor':'announcement-list' ?>"><?php cmsArchiveNotice(); ?>
<?php if (!$editing): ?><div class="announcement-heading-row"><div class="announcement-heading"><h1><?= $label ?>s</h1><?php endif; ?>
<nav class="simple-toolbar" aria-label="Announcement navigation">
<a class="simple-button" href="dashboard.php"><i class="fa fa-home" aria-hidden="true"></i> Home</a>
<?php if ($editing): ?><a class="simple-button" href="<?= announcementEscape($listUrl) ?>">All <?= $label ?>s</a><?php else: ?><a class="simple-button primary" href="<?= announcementEscape($listUrl) ?>&amp;new=1"><i class="fa fa-plus" aria-hidden="true"></i> New <?= $label ?></a><?php endif; ?>
</nav>
<?php if ($editing): ?><h1>Announcement admin</h1><?php else: ?></div><?php endif; ?>
<nav class="simple-toolbar announcement-tabs" aria-label="Announcement types">
<?php foreach (['announcement'=>'Announcement','super'=>'Super Announcement'] as $tabType=>$tabLabel): ?>
<a class="simple-button <?= $type===$tabType?'primary':'' ?>" href="simple-announcements.php?type=<?= $tabType ?>" <?= $type===$tabType?'aria-current="page"':'' ?>><?= $tabLabel ?></a>
<?php endforeach; ?>
</nav>
<?php if (!$editing): ?></div><?php else: ?>
<h2><?= ($isNew ? 'New ' : 'Edit ').$label ?></h2>
<p><?= $type==='super' ? 'Opens on the homepage. Visitors can close it or hide it for 10 days.' : 'Displays below the header as an expandable announcement bar.' ?></p>
<?php endif; ?>
<?php if ($notice): ?><div class="message" role="status"><?= announcementEscape($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="message error" role="alert"><?= announcementEscape($error) ?></div><?php endif; ?>
<?php if ($editing): ?>
<form method="post" id="announcement-form">
<input type="hidden" name="csrf" value="<?= announcementEscape($_SESSION['simple_announcements_csrf']) ?>">
<input type="hidden" name="revision" value="<?= announcementEscape($revision) ?>">
<div class="editor-panel"><h2>Announcement text</h2>
<label for="heading"><?= $type==='super'?'Title':'Heading' ?></label><input type="text" id="heading" name="heading" maxlength="128" value="<?= announcementEscape($values['heading']) ?>" <?= $type==='announcement'?'required':'' ?>>
<label for="shortheading"><?= $type==='super'?'Subtitle':'Short heading' ?></label><p class="field-help"><?= $type==='super'?'Optional text below the title.':'Shown on the collapsed bar. Leave blank to use the heading.' ?></p><input type="text" id="shortheading" name="shortheading" maxlength="32" value="<?= announcementEscape($values['shortheading']) ?>">
<label for="announcement-text">Text</label><p class="field-help">Enter your announcement message. Use the formatting buttons to style your message.</p>
<textarea class="announcement-text" id="announcement-text" name="text" rows="10"><?= announcementEscape($values['text']) ?></textarea>
</div>
<div class="editor-panel"><h2>Colours</h2>
<?php foreach (['bgcolor'=>'Background colour','textcolor'=>'Text colour'] as $key=>$label): ?>
<label for="<?= $key ?>"><?= $label ?></label><input type="color" id="<?= $key ?>" name="<?= $key ?>" value="<?= announcementEscape($values[$key]) ?>" required>
<?php endforeach; ?></div>
<div class="editor-panel"><h2>Dates and visibility</h2>
<p class="field-help">The announcement appears within these dates when Publish is Yes. If several qualify, the earliest start date appears first, then the lowest sort order.</p>
<?php foreach (['showfrom'=>'Show from','showto'=>'Show to'] as $key=>$label): ?>
<label for="<?= $key ?>"><?= $label ?></label><input type="date" id="<?= $key ?>" name="<?= $key ?>" value="<?= announcementEscape($values[$key]) ?>" required>
<?php endforeach; ?>
<?php if ($type==='announcement'): ?>
<label for="status">Display on page load</label><p class="field-help" id="status-help">Show starts the published bar expanded. Hide starts it collapsed, with the short heading still visible. Visitors can expand or collapse it.</p>
<select id="status" name="status" aria-describedby="status-help"><?php foreach (['show'=>'Show — expanded','hide'=>'Hide — collapsed'] as $value=>$display): ?><option value="<?= $value ?>" <?= $values['status']===$value?'selected':'' ?>><?= $display ?></option><?php endforeach; ?></select>
<?php endif; ?>
<?php foreach (['showonweb'=>['Publish',['No'=>'No','Yes'=>'Yes']]] as $key=>[$label,$options]): ?>
<label for="<?= $key ?>"><?= $label ?></label><select id="<?= $key ?>" name="<?= $key ?>"><?php foreach ($options as $value=>$display): ?><option value="<?= $value ?>" <?= $values[$key]===$value?'selected':'' ?>><?= $display ?></option><?php endforeach; ?></select>
<?php endforeach; ?>
<label for="sort">Sort order</label><input type="number" id="sort" name="sort" min="0" max="2147483647" value="<?= announcementEscape($values['sort']) ?>" required>
</div>
<div class="section-save-dock"><span id="editor-save-status" role="status">Loading text editor…</span><button id="announcement-save" disabled class="simple-button primary" type="submit"><i class="fa fa-check" aria-hidden="true"></i> Save <?= $label ?></button></div>
</form>
<?php else: ?>
<div class="announcement-list-summary"><div class="announcement-summary-copy"><p><?= $type==='super' ? 'Opens on the homepage. Visitors can close it or hide it for 10 days.' : 'Displays below the header as an expandable announcement bar.' ?></p><p><?= $listState['total'] ?> <?= $label ?><?= $listState['total']===1?'':'s' ?> · Page <?= $listPage ?> of <?= $listState['pages'] ?></p></div>
<?= renderCmsListPagination($label.' pages top',$listPage,$listState['pages'],static fn($number)=>$baseListUrl.'&p='.$number) ?></div>
<?php if (!$announcements): ?><p>No <?= $label ?>s yet. Choose New <?= $label ?> to create one.</p><?php endif; ?>
<?php foreach ($announcements as $item):
    $published=$item['showonweb']==='Yes';
    $active=$published && $item['showfrom']<=date('Y-m-d') && $item['showto']>=date('Y-m-d');
    $state=$active?'Active':($published?($item['showfrom']>date('Y-m-d')?'Scheduled':'Expired'):'Not active');
?>
<article class="section-card" id="announcement-<?= (int)$item['id'] ?>">
<h2><?= announcementEscape(mb_strimwidth(!empty($item['heading']) ? $item['heading'] : trim(html_entity_decode(strip_tags($item['text']), ENT_QUOTES, 'UTF-8')),0,150,'…')) ?></h2>
<p><span class="status <?= $active?'':'unpublished' ?>"><?= $state ?></span></p>
<p><?= announcementEscape($item['showfrom']) ?> to <?= announcementEscape($item['showto']) ?></p>
<div class="section-edit-actions">
<a class="simple-button primary" href="<?= announcementEscape($listUrl) ?>&amp;id=<?= (int)$item['id'] ?>"><i class="fa fa-pen" aria-hidden="true"></i> Edit <?= $label ?></a>
<form method="post" action="<?= announcementEscape($listUrl) ?>#announcement-<?= (int)$item['id'] ?>">
<input type="hidden" name="csrf" value="<?= announcementEscape($_SESSION['simple_announcements_csrf']) ?>">
<input type="hidden" name="action" value="publication"><input type="hidden" name="announcement_id" value="<?= (int)$item['id'] ?>">
<input type="hidden" name="published" value="<?= $published?'No':'Yes' ?>">
<button type="submit" class="simple-button publication-toggle <?= $published?'is-published':'is-unpublished' ?>" aria-label="<?= $published?'Unpublish':'Publish' ?> <?= announcementEscape($item['heading'] ?: $label.' '.$item['id']) ?>"><i class="fa <?= $published?'fa-eye':'fa-eye-slash' ?>" aria-hidden="true"></i><span><?= $published?'Published':'Not published' ?><small><?= $published?'Click to unpublish':'Click to publish' ?></small></span></button>
</form><?= cmsArchiveButton('announcement',$item,$listUrl,$item['heading'] ?: $label) ?>
</div>
</article>
<?php endforeach; ?>
<?= renderCmsListPagination($label.' pages bottom',$listPage,$listState['pages'],static fn($number)=>$baseListUrl.'&p='.$number) ?>
<?php endif; ?>
</section></section>
<?php include 'include/footer-code.php'; ?>
<?php if ($editing): ?><script src="js/simple-announcements.js?v=1"></script><?php endif; ?>
</section></body></html>
