<?php
/** Accept a Mixcloud show URL, with support for the site's old Oli Peter slug references. */
function cmsMixcloudUrl(string $value,bool $legacy=true): ?string
{
    $value=trim($value);if($value==='' || strlen($value)>2048)return null;
    if(preg_match('~^(?:www\.)?mixcloud\.com/~i',$value))$value='https://'.$value;
    if(preg_match('~^https?://~i',$value)){
        $url=parse_url($value);
        if(!$url || !in_array(strtolower($url['host'] ?? ''),['mixcloud.com','www.mixcloud.com'],true) || isset($url['user']) || isset($url['pass']) || isset($url['port']))return null;
        $parts=explode('/',trim($url['path'] ?? '','/'));
    }elseif($legacy){
        $parts=explode('/',trim($value,'/'));
        if(count($parts)===1)$parts=['oli-peter',$parts[0]];
        elseif(count($parts)!==2 || $parts[0]!=='oli-peter')return null;
    }else{return null;}
    if(count($parts)!==2)return null;
    $account=rawurldecode($parts[0]);$show=rawurldecode($parts[1]);
    if(!preg_match('/^[a-zA-Z0-9_-]+$/D',$account) || !preg_match('/^[\pL\pN._~-]+$/uD',$show) || in_array($show,['.','..'],true))return null;
    $result='https://www.mixcloud.com/'.rawurlencode($account).'/'.rawurlencode($show).'/';
    return strlen($result)<=512?$result:null;
}
function cmsFeedUrl(array $feed): ?string
{
    if(($feed['mediasource'] ?? '')==='mixcloud')return cmsMixcloudUrl((string)$feed['mediaref']);
    $reference=(string)($feed['mediaref'] ?? '');
    if(($feed['mediasource'] ?? '')==='vimeo' && preg_match('/^[0-9]+(?:\?h=[a-zA-Z0-9]+)?$/D',$reference))return 'https://vimeo.com/'.$reference;
    if(($feed['mediasource'] ?? '')==='youtube' && preg_match('/^[a-zA-Z0-9_-]+$/D',$reference))return 'https://www.youtube.com/watch?v='.$reference;
    return null;
}
