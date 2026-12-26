<?php
ob_start();
$pageType = ''; $simpleDashboard = true; $customcss = '';
require 'setting/main-top-files.php';
require 'controllers/simpleSection.php';
require_once __DIR__.'/../../private/CmsImages.php';
$imageLibrary = new CmsImages($conn);
$role = $USER->getUserRole();
$access = DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=8 AND m.url='recordViewv4.php' AND m.showonweb='Yes' AND r.level<=? LIMIT 1", [(int)($role['level'] ?? -1)])->fetch();
if (!$user || !$access) { http_response_code(403); exit('You do not have permission to edit page content.'); }
function sectionEscape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$pageId = filter_var($_GET['page'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$sectionId = filter_var($_GET['section'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$isNew = !$sectionId && ($_GET['new'] ?? '') === '1';
$canAdd = (bool)DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=8 AND m.url='recordAddv4.php' AND m.showonweb='Yes' AND r.level<=? LIMIT 1", [(int)($role['level'] ?? -1)])->fetch();
if ($isNew && !$canAdd) { http_response_code(403); exit('You do not have permission to add sections.'); }
$page = DB::query('SELECT * FROM pages WHERE id=? AND archived=0', [$pageId])->fetch();
if ($isNew && $page && !isset($_GET['layout'])) { include __DIR__.'/include/choose-section-layout.php'; exit; }
$section = DB::query('SELECT * FROM content WHERE id=? AND page=? AND archived=0', [$sectionId, $pageId])->fetch();
if ($isNew && $page) {
    $nextSort = min(2147483647, (int)DB::query('SELECT COALESCE(MAX(sort),0) FROM content WHERE page=? AND archived=0',[$pageId])->fetchColumn()+10);
    $section = blankSimpleSection($pageId,$nextSort,(string)$user['username']);
    $newLayout = cmsSectionLayout($conn,(int)($_GET['layout'] ?? 0));
    if (!$newLayout) { http_response_code(400); exit('Please choose an available section layout.'); }
    $section['layout'] = (int)$newLayout['id'];
    if ($newLayout['url']==='content-banner-full.php') $section['padding-bottom']=0;
}
if (!$page || !$section) { http_response_code(404); exit('Page section not found.'); }
$layout = DB::query('SELECT name FROM layout WHERE id=?', [$section['layout']])->fetchColumn();
$_SESSION['simple_pages_csrf'] = $_SESSION['simple_pages_csrf'] ?? bin2hex(random_bytes(32));
$revision = hash('sha256', json_encode($section));
$values = $section; $error = '';
$fields = simpleSectionFields($section);
$sectionLayout = cmsSectionLayout($conn,(int)$section['layout']);
$imageOnly = !empty($sectionLayout['image_only']);
$imagePanelInitiallyVisible = $imageOnly;
$operationToken = is_string($_POST['operation_token'] ?? null) ? $_POST['operation_token'] : bin2hex(random_bytes(24));
$imageSnapshot = $imageLibrary->snapshot($sectionId);
$imageRevision = $imageSnapshot['revision'];
$imageDraft = $_POST['image_draft'] ?? '';
if (!is_string($imageDraft) || !isset($_SESSION['image_drafts'][$imageDraft]) || ($_SESSION['image_drafts'][$imageDraft]['kind'] ?? 'content') !== 'content' || (int)$_SESSION['image_drafts'][$imageDraft]['section'] !== $sectionId || (int)$_SESSION['image_drafts'][$imageDraft]['page'] !== $pageId || $_SESSION['image_drafts'][$imageDraft]['created'] < time()-86400) {
    $imageDraft = bin2hex(random_bytes(24));
    $_SESSION['image_drafts'][$imageDraft] = ['section'=>$sectionId,'page'=>$pageId,'created'=>time()];
}
foreach ($_SESSION['image_drafts'] as $token=>$context) { if ($context['created']<time()-86400) unset($_SESSION['image_drafts'][$token]); }
$imageItems = $imageLibrary->items($imageSnapshot);
$imageManifest = array_map(static fn($item)=>array_intersect_key($item,array_flip(['id','alt','caption','published'])), $imageItems);
$imageProfile = $imageLibrary->profile();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_merge($fields,['page','layout','sort','padding-top','padding-bottom']) as $field) { if (isset($_POST[$field]) && is_string($_POST[$field])) { $values[$field] = $_POST[$field]; } }
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['simple_pages_csrf'], $_POST['csrf'])) {
            throw new RuntimeException('This request has expired. Your text is still shown below. Copy any changes before refreshing.');
        }
        if (!is_string($_POST['revision'] ?? null)) { throw new RuntimeException('The section version is missing. Please reopen the section.'); }
        $operation = $_POST['operation'] ?? 'save';
        if ($operation!=='save') { throw new RuntimeException('This action is not available.'); }
        if (($isNew) && isset($_SESSION['simple_section_copies'][$operationToken])) {
            $result = $_SESSION['simple_section_copies'][$operationToken];
            header('Location: simple-section.php?page='.$result['page'].'&section='.$result['id']);
            exit;
        }
        if (!is_string($_POST['images_manifest'] ?? null) || strlen($_POST['images_manifest'])>100000 || !is_string($_POST['images_revision'] ?? null)) { throw new RuntimeException('The image selection was not received. Please reopen the section.'); }
        $imageManifest = json_decode($_POST['images_manifest'],true,64,JSON_THROW_ON_ERROR);
        if (!is_array($imageManifest) || !array_is_list($imageManifest)) { throw new RuntimeException('The image selection is not valid.'); }
        $imageItems = $imageLibrary->editorItems($imageManifest,$imageSnapshot,$imageDraft,CmsImages::owner());
        $conn->beginTransaction();
        if ($isNew) {
            $result = createSimpleSection($conn, $section, $_POST);
            $destinationPage = $result['page']; $destinationId = $result['id'];
        } else {
            $destinationPage = saveSimpleSection($conn, $pageId, $sectionId, $_POST, $_POST['revision']);
            $destinationId = $sectionId;
        }
        $imageLibrary->apply($sectionId,$destinationId,$imageManifest,$_POST['images_revision'],$imageDraft,CmsImages::owner());
        $conn->commit();
        $imageLibrary->retainFiles();
        if ($isNew) {
            $_SESSION['simple_section_copies'][$operationToken] = $result;
            if (count($_SESSION['simple_section_copies'])>50) { array_shift($_SESSION['simple_section_copies']); }
        }
        $_SESSION['simple_section_saved'] = $destinationId;
        $_SESSION['simple_section_message'] = $isNew ? 'New section saved. It is not published.' : 'Saved.';
        header('Location: simple-section.php?page=' . $destinationPage . '&section=' . $destinationId);
        exit;
    } catch (Throwable $exception) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        $imageLibrary->discardFiles();
        $error = $exception instanceof RuntimeException && !($exception instanceof PDOException) ? $exception->getMessage() : 'Your changes could not be saved. Your text is still shown below. Please try again.';
        if ($exception instanceof PDOException) { error_log('Simple section save failed: ' . $exception->getCode()); }
        if (is_string($_POST['images_revision'] ?? null)) { $imageRevision = $_POST['images_revision']; }
        // Retain the submitted version to prevent a second save overwriting a concurrent edit.
        if (is_string($_POST['revision'] ?? null)) { $revision = $_POST['revision']; }
    }
}
if (!is_array($imageManifest) || !array_is_list($imageManifest)) { $imageManifest = array_map(static fn($item)=>array_intersect_key($item,array_flip(['id','alt','caption','published'])), $imageItems); }
$saved = ($_SESSION['simple_section_saved'] ?? null) === $sectionId;
$savedMessage = $_SESSION['simple_section_message'] ?? 'Saved.';
unset($_SESSION['simple_section_saved'],$_SESSION['simple_section_message']);
$pageChoices = DB::query('SELECT id,name FROM pages WHERE archived=0 AND (showincms=1 OR id=?) ORDER BY sort,id', [$pageId])->fetchAll();
$layoutGroups = cmsSectionLayoutGroups($conn);
$selectedLayoutGroup = is_string($_POST['layout_group'] ?? null) && isset($layoutGroups[$_POST['layout_group']]) ? $_POST['layout_group'] : ($sectionLayout['group'] ?? 'content');
$layoutChoices = $layoutGroups[$selectedLayoutGroup]['layouts'] ?? [];
$back = 'simple-pages.php?page=' . $pageId . '#section-' . $sectionId;
?>
<!DOCTYPE html><html lang="en"><head>
<?php include 'include/header-code.php'; ?>
<link rel="stylesheet" href="css/simple-pages.css?v=<?= filemtime(__DIR__ . '/css/simple-pages.css') ?>">
<link rel="stylesheet" href="css/simple-section.css?v=<?= filemtime(__DIR__ . '/css/simple-section.css') ?>">
</head><body>
<script>if(window.matchMedia('(min-width: 769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container">
<?php include 'include/header.php'; include 'include/sidebar.php'; ?>
<section id="main-content"><section class="wrapper simple-pages section-editor">
<nav class="simple-toolbar" aria-label="Section navigation"><a class="simple-button" href="<?= sectionEscape($back) ?>"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back to <?= sectionEscape($page['name']) ?></a></nav>
<h1><?= $isNew ? 'New section' : 'Edit section' ?></h1>
<p class="editor-context"><?= sectionEscape($page['name']) ?> / <?= sectionEscape($section['heading'] ?: ($section['title'] ?: 'New section')) ?></p>
<?php if ($saved): ?><div class="message" role="status"><?= sectionEscape($savedMessage) ?></div><?php endif; ?>
<?php if ($error): ?><div class="message error" role="alert"><?= sectionEscape($error) ?></div><?php endif; ?>
<p><?= $section['showonweb']==='Yes' ? 'This section is published. Saving updates its content on the website.' : 'This section is not published. Saving keeps it unpublished.' ?></p>
<form id="section-edit-form" method="post">
<input type="hidden" name="csrf" value="<?= sectionEscape($_SESSION['simple_pages_csrf']) ?>">
<input type="hidden" name="revision" value="<?= sectionEscape($revision) ?>">
<input type="hidden" name="operation_token" value="<?= sectionEscape($operationToken) ?>">
<div class="editor-tabs" role="tablist" aria-label="Section editor">
<?php if (!$imageOnly): ?><button type="button" class="simple-button editor-tab" id="text-tab" role="tab" aria-selected="true" aria-controls="text-panel" tabindex="0"><i class="fa fa-align-left" aria-hidden="true"></i> Text</button><?php endif; ?>
<button type="button" class="simple-button editor-tab" id="settings-tab" role="tab" aria-selected="false" aria-controls="settings-panel" tabindex="-1"><i class="fa fa-gear" aria-hidden="true"></i> Settings</button>
<button type="button" class="simple-button editor-tab" id="image-tab" role="tab" aria-selected="<?= $imageOnly?'true':'false' ?>" aria-controls="image-panel" tabindex="<?= $imageOnly?'0':'-1' ?>"><i class="fa fa-image" aria-hidden="true"></i> Image</button>
</div>
<?php if (!$imageOnly): ?>
<section id="text-panel" class="editor-tab-panel" role="tabpanel" aria-labelledby="text-tab">
<div class="editor-panel">
<h2>Heading and section name</h2>
<label for="section-heading">Heading</label><p class="field-help" id="heading-help">The main heading for this section.</p>
<input id="section-heading" name="heading" type="text" maxlength="50" value="<?= sectionEscape($values['heading']) ?>" aria-describedby="heading-help">
<label for="section-showheading">Show heading on the page</label>
<select id="section-showheading" name="showheading"><option value="Yes" <?= $values['showheading']==='Yes'?'selected':'' ?>>Yes</option><option value="No" <?= $values['showheading']==='No'?'selected':'' ?>>No</option></select>

</div>
<div class="editor-panel"><h2>Main text</h2>
<label for="section-subheading">Subheading (optional)</label><input id="section-subheading" name="subheading" type="text" maxlength="64" value="<?= sectionEscape($values['subheading']) ?>">
<label for="section-text">Main text</label><textarea id="section-text" class="section-richtext" name="text" rows="12"><?= sectionEscape($values['text']) ?></textarea>
</div>
<div class="editor-panel"><h2>Second text area</h2><p class="field-help">For layouts with a second column or additional text. Leave blank if you do not use it.</p>
<?php if (in_array('subheading1',$fields,true)): ?><label for="section-subheading1">Second subheading</label><input id="section-subheading1" name="subheading1" type="text" maxlength="256" value="<?= sectionEscape($values['subheading1']) ?>"><?php endif; ?>
<label for="section-text1">Second text</label><textarea id="section-text1" class="section-richtext" name="text1" rows="10"><?= sectionEscape($values['text1']) ?></textarea>
</div>
<?php foreach (['text2'=>'Additional text 2', 'text3'=>'Additional text 3'] as $field=>$label): if (!in_array($field,$fields,true)) continue; ?>
<div class="editor-panel"><h2><?= $label ?></h2><label for="section-<?= $field ?>"><?= $label ?></label><textarea id="section-<?= $field ?>" class="section-richtext" name="<?= $field ?>" rows="10"><?= sectionEscape($values[$field]) ?></textarea></div>
<?php endforeach; ?>
<div class="editor-panel"><h2>Vimeo video (optional)</h2><label for="section-video">Vimeo address</label><p class="field-help" id="video-help">Copy the video's address from Vimeo and paste it here. A video number also works. Leave blank for no video. The current layout determines whether the video is displayed.</p>
<input id="section-video" name="video" type="text" value="<?= sectionEscape($values['video']) ?>" placeholder="https://vimeo.com/123456789" aria-describedby="video-help"></div>
</section>
<?php endif; ?>
<section id="settings-panel" class="editor-tab-panel" role="tabpanel" aria-labelledby="settings-tab" hidden>
<div class="editor-panel"><h2>Page and layout</h2>
<label for="section-title">Section name</label><p class="field-help" id="title-help">Helps you recognise this section in the CMS. Some layouts also use it to describe the image.</p>
<input id="section-title" name="title" type="text" maxlength="32" value="<?= sectionEscape($values['title']) ?>" aria-describedby="title-help">
<label for="section-page">Page</label><p class="field-help" id="page-help">The page this section belongs to. Changing this and pressing Save moves the section to that page.</p>
<select id="section-page" name="page" aria-describedby="page-help"><?php foreach ($pageChoices as $choice): ?><option value="<?= (int)$choice['id'] ?>" <?= (string)$values['page']===(string)$choice['id']?'selected':'' ?>><?= sectionEscape($choice['name']) ?></option><?php endforeach; ?></select>
<label for="section-layout-group">Section type</label>
<select id="section-layout-group" name="layout_group"><?php foreach ($layoutGroups as $group=>$details): ?><option value="<?= sectionEscape($group) ?>" <?= $selectedLayoutGroup===$group?'selected':'' ?>><?= sectionEscape($details['label']) ?></option><?php endforeach; ?></select>
<label for="section-layout">Layout</label><p class="field-help" id="layout-help">Controls how this section displays on the website. Only layouts suitable for the chosen section type are shown. Save a layout change to load its editing controls.</p>
<select id="section-layout" name="layout" required aria-describedby="layout-help"><?php if (!in_array((int)$values['layout'], array_map('intval',array_column($layoutChoices,'id')),true)): ?><option value="" selected disabled>Choose a suitable layout</option><?php endif; ?><?php foreach ($layoutChoices as $choice): ?><option value="<?= (int)$choice['id'] ?>" <?= (string)$values['layout']===(string)$choice['id']?'selected':'' ?>><?= sectionEscape($choice['name']) ?></option><?php endforeach; ?></select>
<label for="section-sort">Sort order</label><p class="field-help" id="sort-help">Lower numbers appear first. You can also arrange sections using Move up and Move down on the page.</p>
<input type="number" id="section-sort" name="sort" min="0" max="2147483647" step="1" required value="<?= sectionEscape($values['sort']) ?>" aria-describedby="sort-help">
</div>
<div class="editor-panel"><h2>Spacing</h2><p class="field-help">Space above and below this whole element, in pixels. These values apply on all screen sizes. Use 0 for no gap.</p>
<div class="section-spacing-fields">
<div><label for="section-padding-top">Padding top (px)</label><input id="section-padding-top" name="padding-top" type="number" min="0" max="1000" step="1" required value="<?= sectionEscape($values['padding-top'] ?? 0) ?>"></div>
<div><label for="section-padding-bottom">Padding bottom (px)</label><input id="section-padding-bottom" name="padding-bottom" type="number" min="0" max="1000" step="1" required value="<?= sectionEscape($values['padding-bottom'] ?? 0) ?>"></div>
</div></div>
</section>
<?php include __DIR__.'/include/simple-image-panel.php'; ?>
<div class="section-save-dock"><span id="editor-save-status" role="status">Loading text editor…</span><button id="section-save" class="simple-button primary" type="submit" disabled><i class="fa fa-check" aria-hidden="true"></i> Save</button></div>
</form>
</section></section>
<?php include 'include/footer-code.php'; ?>
<script src="js/section-images.js?v=<?= filemtime(__DIR__ . '/js/section-images.js') ?>"></script>
<script type="application/json" id="section-layout-choices"><?= json_encode($layoutGroups,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script src="js/section-layouts.js?v=<?= filemtime(__DIR__.'/js/section-layouts.js') ?>" defer></script>
<script src="js/simple-section.js?v=<?= filemtime(__DIR__ . '/js/simple-section.js') ?>"></script>
</section></body></html>
