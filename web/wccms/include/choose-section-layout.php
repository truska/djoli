<?php $imageOnly=true; ?>
<!doctype html><html lang="en"><head><?php include __DIR__.'/header-code.php'; ?>
<link rel="stylesheet" href="css/simple-pages.css?v=<?= filemtime(__DIR__.'/../css/simple-pages.css') ?>">
<link rel="stylesheet" href="css/simple-section.css?v=<?= filemtime(__DIR__.'/../css/simple-section.css') ?>">
</head><body><script>if(window.matchMedia('(min-width: 769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include __DIR__.'/header.php'; include __DIR__.'/sidebar.php'; ?>
<section id="main-content"><section class="wrapper simple-pages section-editor">
<nav class="simple-toolbar" aria-label="Section navigation"><a class="simple-button" href="simple-pages.php?page=<?= $pageId ?>">&larr; Back to <?= sectionEscape($page['name']) ?></a></nav>
<h1>Add a section</h1><p>Choose what to add to <?= sectionEscape($page['name']) ?>. You can arrange it with the other sections afterwards.</p>
<form method="get" class="editor-panel">
<input type="hidden" name="page" value="<?= $pageId ?>"><input type="hidden" name="new" value="1">
<label for="new-section-layout">Section layout</label>
<select id="new-section-layout" name="layout" required>
<?php foreach (cmsSectionLayoutGroups($conn) as $group): ?><optgroup label="<?= sectionEscape($group['label']) ?>"><?php foreach ($group['layouts'] as $choice): ?><option value="<?= (int)$choice['id'] ?>" <?= $choice['url']==='content-standard-stage.php'?'selected':'' ?>><?= sectionEscape($choice['name']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
</select>
<p class="field-help">A banner needs images only. Blog content displays the article selected by its web address. Recent blogs can be added to any page.</p>
<button type="submit" class="simple-button primary">Continue</button>
</form>
</section></section><?php include __DIR__.'/footer-code.php'; ?><script src="js/simple-list.js?v=<?= filemtime(__DIR__.'/../js/simple-list.js') ?>"></script></section></body></html>
