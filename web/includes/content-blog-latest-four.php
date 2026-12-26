<?php
// A normal CMS content layout for a single row of the four latest blog stories.
require_once __DIR__.'/blog-index-cards.php';
$latestFourPosts=array_slice(publicBlogRelatedPosts($conn),0,4);
if(!$latestFourPosts)return;
$latestFourBase=rtrim((string)($baseURL ?? ''),'/');
$latestFourEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$latestFourId='latest-four-'.(int)$rowcontent['id'];
?>
<link rel="stylesheet" href="<?= $latestFourEscape($latestFourBase) ?>/css/blog-index.css?v=<?= filemtime(__DIR__.'/../css/blog-index.css') ?>">
<link rel="stylesheet" href="<?= $latestFourEscape($latestFourBase) ?>/css/blog-related.css?v=<?= filemtime(__DIR__.'/../css/blog-related.css') ?>">
<section class="blog-index blog-related latest-four-blogs" aria-labelledby="<?= $latestFourId ?>-title">
    <header class="blog-index-heading blog-related-heading"><h2 id="<?= $latestFourId ?>-title"><?= $latestFourEscape($rowcontent['heading'] ?: 'Latest blogs') ?></h2><a class="blog-related-all" href="<?= $latestFourEscape($latestFourBase.'/blog-index') ?>">View all blogs <span aria-hidden="true">&rarr;</span></a></header>
    <?= renderPublicBlogCards($latestFourPosts,$latestFourBase,$latestFourId.'-post') ?>
</section>
