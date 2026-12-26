<?php
/** Existing announcement images, with a static poster and controls for animated GIFs. */
function announcementImageHtml(string $filename,string $heading,string $baseURL): string
{
    if(!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:gif|png|jpe?g|webp)$/iD',$filename))return '';
    $escape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
    $folder=is_file(__DIR__.'/../web/filestore/images/announcements/'.$filename)?'filestore/images/announcements/':'images/announcement/';
    $url=rtrim($baseURL,'/').'/'.$folder.$filename;
    $poster=preg_replace('/\.gif$/i','.png',$filename);
    $animated=str_ends_with(strtolower($filename),'.gif') && is_file(__DIR__.'/../web/'.$folder.$poster);
    $alt=$filename==='falling-pounds-v1.gif'?'Illustrated pound notes falling.':$heading;
    if(!$animated)return '<img src="'.$escape($url).'" alt="'.$escape($alt).'" class="img-fluid rounded">';
    $posterURL=rtrim($baseURL,'/').'/'.$folder.$poster;
    return '<div class="announcement-animation"><img src="'.$escape($posterURL).'" data-animation-src="'.$escape($url).'" data-animation-poster="'.$escape($posterURL).'" alt="'.$escape($alt).'" width="520" height="320" class="img-fluid rounded"><button type="button" class="announcement-animation-toggle" aria-pressed="false" hidden>Play animation</button></div>';
}
