<?php
ob_start();$pageType='';$simpleDashboard=true;$customcss='';
require 'setting/main-top-files.php';require_once 'controllers/simpleArchive.php';require 'controllers/simpleBlog.php';require_once __DIR__.'/controllers/listPagination.php';require_once __DIR__.'/../../private/CmsImages.php';
$level=(int)($USER->getUserRole()['level'] ?? -1);
if(!$user || !blogCan($conn,$level)){http_response_code(403);exit('You do not have permission to edit blogs.');}
$canAdd=blogCan($conn,$level,'add');
$images=new CmsImages($conn,null,'blog');
$_SESSION['simple_pages_csrf']=$_SESSION['simple_pages_csrf'] ?? bin2hex(random_bytes(32));
$search=is_string($_GET['q'] ?? null)?mb_substr(trim($_GET['q']),0,100,'UTF-8'):'';
$status=in_array($_GET['status'] ?? '',['Yes','No'],true)?$_GET['status']:'';
$listPage=max(1,(int)filter_var($_GET['p'] ?? 1,FILTER_VALIDATE_INT));$pageSize=24;
$params=['q'=>$search,'status'=>$status,'p'=>$listPage];$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['simple_pages_csrf'],$_POST['csrf']))throw new RuntimeException('This request has expired. Refresh the list and try again.');
        $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);$published=$_POST['published'] ?? null;
        if(!$id || !is_string($published))throw new RuntimeException('Please choose a blog and publication status.');
        $conn->beginTransaction();publishBlog($conn,$id,$published);$conn->commit();
        $_SESSION['simple_blog_notice']=$published==='Yes'?'Blog published.':'Blog unpublished. Its content has been kept.';
        header('Location: simple-blogs.php?'.http_build_query($params).'#blog-'.$id);exit;
    }catch(Throwable $exception){if($conn->inTransaction())$conn->rollBack();$error=$exception instanceof RuntimeException && !($exception instanceof PDOException)?$exception->getMessage():'The blog status could not be saved. Please try again.';}
}
$where='archived=0';$args=[];
if($search!==''){$where.=" AND (title LIKE ? ESCAPE '!' OR text LIKE ? ESCAPE '!')";$term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';$args[]=$term;$args[]=$term;}
if($status!==''){$where.=' AND showonweb=?';$args[]=$status;}
$total=(int)DB::query('SELECT COUNT(*) FROM blog WHERE '.$where,$args)->fetchColumn();$pageCount=max(1,(int)ceil($total/$pageSize));$listPage=min($listPage,$pageCount);$params['p']=$listPage;
$blogs=DB::query('SELECT * FROM blog WHERE '.$where.' ORDER BY date DESC,id DESC LIMIT '.$pageSize.' OFFSET '.(($listPage-1)*$pageSize),$args)->fetchAll();
$blogRows=array_chunk($blogs,3);
$notice=$_SESSION['simple_blog_notice'] ?? '';unset($_SESSION['simple_blog_notice']);
function blogListUrl(array $params,int $page): string {$params['p']=$page;return 'simple-blogs.php?'.http_build_query($params);}
?>
<!doctype html><html lang="en"><head><?php include 'include/header-code.php'; ?>
<link rel="stylesheet" href="css/simple-pages.css?v=<?= filemtime(__DIR__.'/css/simple-pages.css') ?>">
<link rel="stylesheet" href="css/simple-blogs.css?v=<?= filemtime(__DIR__.'/css/simple-blogs.css') ?>">
</head><body><script>if(window.matchMedia('(min-width: 769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include 'include/header.php';include 'include/sidebar.php'; ?>
<section id="main-content"><section class="wrapper simple-pages blog-list"><?php cmsArchiveNotice(); ?>

<div class="blog-heading-row">
<div class="blog-heading"><h1>Edit blogs</h1><nav class="simple-toolbar" aria-label="Blog navigation"><a class="simple-button" href="dashboard.php"><i class="fa fa-home" aria-hidden="true"></i> Home</a><?php if($canAdd): ?><a class="simple-button primary" href="simple-blog.php?new=1"><i class="fa fa-plus" aria-hidden="true"></i> New blog</a><?php endif; ?></nav></div>
<form class="blog-search" method="get" role="search" aria-label="Find blogs"><div><label for="blog-search">Find a blog</label><input type="search" id="blog-search" name="q" value="<?= blogEscape($search) ?>" placeholder="Title or main text"></div><div><label for="blog-status">Publication</label><select id="blog-status" name="status"><option value="">All blogs</option><option value="Yes" <?= $status==='Yes'?'selected':'' ?>>Published</option><option value="No" <?= $status==='No'?'selected':'' ?>>Not published</option></select></div><button type="submit" class="simple-button blog-search-submit" aria-label="Search blogs" title="Search blogs"><i class="fa fa-search" aria-hidden="true"></i></button><?php if($search!=='' || $status!==''): ?><a class="simple-button" href="simple-blogs.php">Clear</a><?php endif; ?></form>
</div>
<?php if($notice): ?><div class="message" role="status"><?= blogEscape($notice) ?></div><?php endif; ?>
<?php if($error): ?><div class="message error" role="alert"><?= blogEscape($error) ?></div><?php endif; ?>
<div class="blog-summary-row">
    <div class="blog-summary"><p>Newest blogs first. Choose a blog to edit its text, settings or images.</p><p><?= $total ?> <?= $total===1?'blog':'blogs' ?> · Page <?= $listPage ?> of <?= $pageCount ?></p></div>
    <?= renderCmsListPagination('Blog pages top',$listPage,$pageCount,static fn($number)=>blogListUrl($params,$number)) ?>
</div>
<?php if(!$blogs): ?><p>No blogs match this selection.</p><?php endif; ?>
<div class="blog-rows">
<?php foreach($blogRows as $rowIndex=>$rowBlogs): ?>
<section class="blog-row" id="blog-row-<?= $rowIndex ?>" aria-label="Blog row <?= $rowIndex+1 ?>">
<ol class="section-list blog-grid" start="<?= $rowIndex*3+1 ?>">
<?php foreach($rowBlogs as $blog): $items=array_values(array_filter($images->items($images->snapshot((int)$blog['id'])),static fn($item)=>$item['published'] && $item['url']!==''));$cover=null;foreach($items as $item){if($item['cover']){$cover=$item;break;}}$cover=$cover ?? ($items[0] ?? null);$published=$blog['showonweb']==='Yes'; ?>
<li class="section-card" id="blog-<?= (int)$blog['id'] ?>"><div class="section-description">
<?php if($cover): ?><img src="<?= blogEscape($cover['url']) ?>" alt=""><?php endif; ?>
<div class="blog-card-heading"><h2 id="blog-title-<?= (int)$blog['id'] ?>"><?= blogEscape($blog['title'] ?: 'Untitled blog') ?></h2><p class="blog-card-meta"><time datetime="<?= blogEscape($blog['date']) ?>"><?= blogEscape(date('j M Y',strtotime($blog['date']) ?: 0)) ?></time><span class="status <?= $published?'':'unpublished' ?>"><?= $published?'Published':'Not published' ?></span><button type="button" class="blog-preview-toggle" aria-expanded="false" aria-controls="blog-preview-<?= (int)$blog['id'] ?>" aria-describedby="blog-title-<?= (int)$blog['id'] ?>"><i class="fa fa-chevron-down" aria-hidden="true"></i> <span class="sr-only">Expand</span></button></p></div></div>
<?php $summary=html_entity_decode(strip_tags(preg_replace('/<\/(p|div)>|<br\s*\/?>/i',"\n",$blog['shorttext'] ?: $blog['text'])),ENT_QUOTES,'UTF-8'); ?>
<div class="blog-preview" id="blog-preview-<?= (int)$blog['id'] ?>" hidden><p class="section-summary"><?= blogEscape(mb_strimwidth(trim($summary),0,260,'…','UTF-8')) ?: 'No text preview yet.' ?></p></div>
<div class="section-actions"><div class="section-edit-actions">
<a class="simple-button primary" href="simple-blog.php?id=<?= (int)$blog['id'] ?>"><i class="fa fa-pen" aria-hidden="true"></i> Edit blog</a>
<form method="post" action="<?= blogEscape(blogListUrl($params,$listPage)) ?>#blog-<?= (int)$blog['id'] ?>"><input type="hidden" name="csrf" value="<?= blogEscape($_SESSION['simple_pages_csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$blog['id'] ?>"><input type="hidden" name="published" value="<?= $published?'No':'Yes' ?>"><button type="submit" class="simple-button publication-toggle <?= $published?'is-published':'is-unpublished' ?>" aria-label="<?= $published?'Unpublish':'Publish' ?> <?= blogEscape($blog['title']) ?>"><i class="fa <?= $published?'fa-eye':'fa-eye-slash' ?>" aria-hidden="true"></i><span><?= $published?'Published':'Not published' ?><small><?= $published?'Click to unpublish':'Click to publish' ?></small></span></button></form><?= cmsArchiveButton('blog',$blog,blogListUrl($params,$listPage),$blog['title']) ?>
</div></div></li>
<?php endforeach; ?></ol>
</section>
<?php endforeach; ?>
</div>
<?= renderCmsListPagination('Blog pages bottom',$listPage,$pageCount,static fn($number)=>blogListUrl($params,$number)) ?>
</section></section><?php include 'include/footer-code.php'; ?><script src="js/simple-list.js?v=<?= filemtime(__DIR__.'/js/simple-list.js') ?>"></script></section></body></html>
