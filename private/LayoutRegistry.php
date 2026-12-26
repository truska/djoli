<?php
/** The existing layout.type field defines which editor/section a layout suits. */
function cmsLayoutGroup(string $type): string
{
    return $type === 'banner' ? 'content' : $type;
}
function cmsSectionLayoutGroups(PDO $db): array
{
    $labels = ['content'=>'Content', 'blog-content'=>'Blog content', 'recent-blog'=>'Recent blogs', 'blog-list'=>'Blog listing', 'media'=>'Media and mixes', 'review-list'=>'Review listing', 'review-content'=>'Review content', 'form'=>'Forms'];
    $groups = [];
    foreach (DB::run($db,"SELECT id,name,url,type FROM layout WHERE showonweb='Yes' AND archived=0 AND blog_detail=0 ORDER BY sort,id")->fetchAll() as $layout) {
        $group = cmsLayoutGroup($layout['type']);
        if (!isset($labels[$group]) || !preg_match('/^[a-zA-Z0-9_-]+\.php$/D',$layout['url']) || !is_file(__DIR__.'/../web/includes/'.$layout['url'])) continue;
        $layout['image_only'] = $layout['type'] === 'banner';
        $groups[$group]['label'] = $labels[$group];
        $groups[$group]['layouts'][] = $layout;
    }
    return $groups;
}
function cmsSectionLayout(PDO $db, int $id): ?array
{
    foreach (cmsSectionLayoutGroups($db) as $group=>$details) {
        foreach ($details['layouts'] as $layout) if ((int)$layout['id']===$id) return $layout+['group'=>$group];
    }
    return null;
}
