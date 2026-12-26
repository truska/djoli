<?php
/** Public testimonials: eight desktop rows and literal search across public fields. */
function publicReviewIndexState(PDO $db,array $query): array
{
    $search=is_string($query['review_search'] ?? null)?mb_substr(trim($query['review_search']),0,160):'';
    $requested=filter_var($query['review_page'] ?? 1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 1;
    $where="showonweb='Yes' AND archived=0";$params=[];
    if($search!==''){
        $literal='%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $where.=" AND (name LIKE ? ESCAPE '!' OR `from` LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' OR shorttext LIKE ? ESCAPE '!' OR text LIKE ? ESCAPE '!')";
        $params=array_fill(0,5,$literal);
    }
    $total=(int)DB::run($db,'SELECT COUNT(*) FROM testimonial WHERE '.$where,$params)->fetchColumn();
    $perPage=24;$pages=max(1,(int)ceil($total/$perPage));$page=min($requested,$pages);$offset=($page-1)*$perPage;
    $posts=DB::run($db,'SELECT * FROM testimonial WHERE '.$where.' ORDER BY date DESC,id DESC LIMIT '.$perPage.' OFFSET '.$offset,$params)->fetchAll();
    return compact('search','total','perPage','page','pages','posts','offset');
}
function publicReviewIndexUrl(string $base,string $search,int $page): string
{
    $query=[];if($search!=='')$query['review_search']=$search;if($page>1)$query['review_page']=$page;
    return rtrim($base,'/').'/review-index'.($query?'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986):'').'#review-results';
}
function publicReviewIndexExcerpt(array $review): string
{
    $source=trim((string)$review['shorttext'])!==''?$review['shorttext']:$review['text'];
    $plain=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($source),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    return mb_strlen($plain)>125?rtrim(mb_substr($plain,0,122)).'…':$plain;
}
