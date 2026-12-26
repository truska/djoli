<?php
/** Blog-specific layouts are explicitly flagged in the shared layout registry. */
function cmsBlogDetailLayouts(PDO $db): array
{
    return DB::run($db,"SELECT id,name,url FROM layout WHERE type='blog' AND blog_detail=1 AND showonweb='Yes' AND archived=0 ORDER BY sort,id")->fetchAll();
}
function cmsBlogDetailLayoutFile(PDO $db,int $id): ?string
{
    if($id<1)$id=(int)DB::run($db,"SELECT id FROM layout WHERE url='content-blog-stage.php' AND blog_detail=1 AND showonweb='Yes' AND archived=0 ORDER BY id LIMIT 1")->fetchColumn();
    if($id<1)return null;
    $layout=DB::run($db,"SELECT url FROM layout WHERE id=? AND type='blog' AND blog_detail=1 AND showonweb='Yes' AND archived=0",[$id])->fetch();
    if(!$layout || !preg_match('/^[a-zA-Z0-9_-]+\.php$/D',$layout['url']) || $layout['url']==='content-blog.php')return null;
    $root=realpath(dirname(__DIR__).'/web/includes');$path=realpath($root.'/'.$layout['url']);
    return $path && is_file($path) && str_starts_with($path,$root.DIRECTORY_SEPARATOR)?$path:null;
}
