<?php
ob_start(); $pageType=''; $simpleDashboard=true; $customcss='';
require 'setting/main-top-files.php';
require_once __DIR__.'/controllers/aiPrompts.php';
require_once __DIR__.'/controllers/listPagination.php';
$canManage = CmsAccess::allowed($conn, $user, 'ai_prompts_manage');
$_SESSION['ai_prompts_csrf'] ??= bin2hex(random_bytes(32));
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100, 'UTF-8') : '';
$error=''; $editing=false; $values=['id'=>0, 'title'=>'', 'text'=>'']; $revision='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) { http_response_code(403); exit('Only authorised admins can add or edit AI prompts.'); }
    $editing=true;
    foreach (['id','title','text'] as $key) if (is_string($_POST[$key] ?? null)) $values[$key]=$_POST[$key];
    $revision=is_string($_POST['revision'] ?? null) ? $_POST['revision'] : '';
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['ai_prompts_csrf'], $_POST['csrf'])) throw new RuntimeException('This request has expired. Refresh the page and try again.');
        $conn->beginTransaction(); $saved=saveAiPrompt($conn, $user, $_POST); $conn->commit();
        $_SESSION['ai_prompts_notice']='AI prompt saved.';
        header('Location: simple-ai-prompts.php?'.http_build_query(['q'=>$search]).'#prompt-'.$saved, true, 303); exit;
    } catch (Throwable $exception) {
        if ($conn->inTransaction()) $conn->rollBack();
        $error=$exception instanceof RuntimeException && !($exception instanceof PDOException) ? $exception->getMessage() : 'The prompt could not be saved. Your text is still below.';
    }
} elseif ($canManage && (isset($_GET['new']) || isset($_GET['edit']))) {
    $editing=true;
    if (isset($_GET['edit'])) {
        $id=filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $record=$id ? DB::run($conn, 'SELECT id,title,text FROM cms_ai_prompts WHERE id=?', [$id])->fetch() : false;
        if (!$record) { http_response_code(404); $error='Prompt not found.'; $editing=false; }
        else { $values=$record; $revision=aiPromptRevision($record); }
    }
}
$list=listAiPrompts($conn, $search, (int)filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT));
$url=static fn($page) => 'simple-ai-prompts.php?'.http_build_query(['q'=>$search,'p'=>$page]);
$notice=$_SESSION['ai_prompts_notice'] ?? ''; unset($_SESSION['ai_prompts_notice']);
?>
<!doctype html><html lang="en"><head><?php include 'include/header-code.php'; ?>
<link rel="stylesheet" href="css/simple-pages.css?v=<?= filemtime(__DIR__.'/css/simple-pages.css') ?>">
<link rel="stylesheet" href="css/simple-section.css?v=<?= filemtime(__DIR__.'/css/simple-section.css') ?>">
<link rel="stylesheet" href="css/ai-prompts.css?v=<?= filemtime(__DIR__.'/css/ai-prompts.css') ?>">
</head><body><script>if(matchMedia('(min-width:769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include 'include/header.php'; include 'include/sidebar.php'; ?>
<section id="main-content"><section class="wrapper simple-pages ai-prompts<?= $editing?' section-editor':'' ?>">
<h1>AI Prompts</h1>
<p>Find a task, copy its instructions, then paste them into AI with any image or other material the task needs.</p>
<nav class="simple-toolbar" aria-label="AI Prompts navigation"><a class="simple-button" href="dashboard.php">Dashboard</a><?php if ($canManage): ?><a class="simple-button primary" href="simple-ai-prompts.php?new=1#prompt-editor">New prompt</a><?php endif; ?></nav>
<?php if ($notice): ?><p class="message" role="status"><?= aiPromptEscape($notice) ?></p><?php endif; ?>
<?php if ($error): ?><p class="message" role="alert"><?= aiPromptEscape($error) ?></p><?php endif; ?>
<?php if ($editing): ?>
<form method="post" class="editor-panel" id="prompt-editor" action="<?= aiPromptEscape('simple-ai-prompts.php?'.http_build_query(['q'=>$search])) ?>#prompt-editor">
<h2><?= $values['id']?'Edit prompt':'New prompt' ?></h2>
<input type="hidden" name="csrf" value="<?= aiPromptEscape($_SESSION['ai_prompts_csrf']) ?>">
<input type="hidden" name="id" value="<?= aiPromptEscape($values['id']) ?>">
<input type="hidden" name="revision" value="<?= aiPromptEscape($revision) ?>">
<label for="prompt-title">Title</label><input type="text" id="prompt-title" name="title" required maxlength="200" value="<?= aiPromptEscape($values['title']) ?>">
<label for="prompt-text">Prompt text</label><p id="prompt-help">Write the full instructions to copy. Plain text only; line breaks are kept.</p><textarea id="prompt-text" name="text" rows="12" required maxlength="50000" aria-describedby="prompt-help"><?= aiPromptEscape($values['text']) ?></textarea>
<a class="simple-button" href="<?= aiPromptEscape($url($list['page'])) ?>">Cancel</a>
<div class="section-save-dock"><button class="simple-button primary" type="submit">Save prompt</button></div>
</form>
<?php endif; ?>
<table class="table prompt-table"><caption class="sr-only">Reusable AI task instructions</caption><thead>
<tr><th scope="col">Title and prompt text</th><th scope="col">Actions</th></tr>
<tr><td colspan="2"><form method="get" role="search" class="simple-toolbar prompt-search"><label for="prompt-search">Find a prompt</label><input type="search" id="prompt-search" name="q" maxlength="100" placeholder="Title or prompt text" value="<?= aiPromptEscape($search) ?>"><button class="simple-button" type="submit"><i class="fa fa-search" aria-hidden="true"></i> Search</button><?php if ($search!==''): ?><a class="simple-button" href="simple-ai-prompts.php">Clear</a><?php endif; ?></form></td></tr>
</thead><tbody>
<?php foreach ($list['rows'] as $prompt): $id=(int)$prompt['id']; ?>
<tr id="prompt-<?= $id ?>"><td><h2 id="prompt-title-<?= $id ?>"><?= aiPromptEscape($prompt['title']) ?></h2><div class="prompt-text" id="prompt-text-<?= $id ?>"><?= aiPromptEscape($prompt['text']) ?></div></td>
<td><div class="prompt-actions"><button type="button" class="simple-button primary prompt-copy" data-copy-target="prompt-text-<?= $id ?>" aria-describedby="prompt-title-<?= $id ?>">Copy text</button><?php if ($canManage): ?><a class="simple-button" href="<?= aiPromptEscape('simple-ai-prompts.php?'.http_build_query(['edit'=>$id,'q'=>$search,'p'=>$list['page']])) ?>#prompt-editor" aria-describedby="prompt-title-<?= $id ?>">Edit</a><?php endif; ?><span class="prompt-copy-status" role="status" aria-live="polite"></span></div></td></tr>
<?php endforeach; ?>
<?php if (!$list['rows']): ?><tr><td colspan="2"><?= $search!==''?'No prompts match your search.':'No AI prompts yet. An admin can add the first task.' ?></td></tr><?php endif; ?>
</tbody></table>
<p><?= $list['total'] ?> <?= $list['total']===1?'prompt':'prompts' ?> · Page <?= $list['page'] ?> of <?= $list['pages'] ?></p>
<?= renderCmsListPagination('AI prompt pages', $list['page'], $list['pages'], $url) ?>
</section></section><?php include 'include/footer-code.php'; ?>
<script src="js/ai-prompts.js?v=<?= filemtime(__DIR__.'/js/ai-prompts.js') ?>"></script></section></body></html>
