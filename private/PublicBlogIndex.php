<?php
/** Public blog browsing: bounded pages, literal search and stable newest-first order. */
function publicBlogIndexState(PDO $db,array $query): array
{
    $search=is_string($query['blog_search'] ?? null)?mb_substr(trim($query['blog_search']),0,160):'';
    $requested=filter_var($query['blog_page'] ?? 1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 1;
    $where="showonweb='Yes' AND archived=0";$params=[];
    if($search!==''){
        $literal='%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $where.=" AND (title LIKE ? ESCAPE '!' OR shorttext LIKE ? ESCAPE '!' OR text LIKE ? ESCAPE '!' OR text1 LIKE ? ESCAPE '!')";
        $params=[$literal,$literal,$literal,$literal];
    }
    $total=(int)DB::run($db,'SELECT COUNT(*) FROM blog WHERE '.$where,$params)->fetchColumn();
    $perPage=24; // Eight rows of three cards on desktop.
    $pages=max(1,(int)ceil($total/$perPage));$page=min($requested,$pages);$offset=($page-1)*$perPage;
    $posts=DB::run($db,'SELECT id,title,slug,date,text,shorttext,video FROM blog WHERE '.$where.' ORDER BY date DESC,id DESC LIMIT '.$perPage.' OFFSET '.$offset,$params)->fetchAll();
    return compact('search','total','perPage','page','pages','posts','offset');
}
function publicBlogIndexUrl(string $base,string $search,int $page): string
{
    $query=[];if($search!=='')$query['blog_search']=$search;if($page>1)$query['blog_page']=$page;
    return rtrim($base,'/').'/blog-index'.($query?'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986):'').'#blog-results';
}
function publicBlogIndexExcerpt(array $post): string
{
    $source=trim((string)($post['shorttext'] ?? ''))!==''?$post['shorttext']:$post['text'];
    $plain=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($source),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    return mb_strlen($plain)>125?rtrim(mb_substr($plain,0,122)).'…':$plain;
}

/** The limit follows the exclusion, so the current article never consumes a slot. */
function publicBlogRelatedPosts(PDO $db,int $excludeId=0): array
{
    return DB::run($db,"SELECT id,title,slug,date,text,shorttext,video FROM blog WHERE showonweb='Yes' AND archived=0 AND id<>? ORDER BY date DESC,id DESC LIMIT 8",[max(0,$excludeId)])->fetchAll();
}
