<?php
/** Public mixes only: six per page, literal title search. */
function publicMixIndexState(PDO $db,array $query): array
{
    $search=is_string($query['mix_search'] ?? null)?mb_substr(trim($query['mix_search']),0,160):'';
    $requested=filter_var($query['mix_page'] ?? 1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 1;
    $where="mediatype='musicmix' AND showonweb='Yes' AND archived=0";$params=[];
    if($search!==''){
        $literal='%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $where.=" AND title LIKE ? ESCAPE '!'";
        $params=[$literal];
    }
    $total=(int)DB::run($db,'SELECT COUNT(*) FROM feeds WHERE '.$where,$params)->fetchColumn();
    $perPage=6;$pages=max(1,(int)ceil($total/$perPage));$page=min($requested,$pages);$offset=($page-1)*$perPage;
    $posts=DB::run($db,'SELECT id,title,date,mediatype,mediasource,mediaref FROM feeds WHERE '.$where.' ORDER BY date DESC,id DESC LIMIT '.$perPage.' OFFSET '.$offset,$params)->fetchAll();
    return compact('search','total','perPage','page','pages','posts','offset');
}
function publicMixIndexUrl(string $base,string $search,int $page): string
{
    $query=[];if($search!=='')$query['mix_search']=$search;if($page>1)$query['mix_page']=$page;
    return rtrim($base,'/').'/my-mixes'.($query?'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986):'').'#mix-results';
}
