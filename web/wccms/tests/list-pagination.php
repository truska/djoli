<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../controllers/listPagination.php';
function pagerCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$url=static fn($page)=>'list.php?type=super&q=A%26B&p='.$page;
$single=renderCmsListPagination('Pages',1,1,$url);
pagerCheck(str_contains($single,'aria-current="page" aria-label="Page 1"'),'Single-page number hidden');
pagerCheck(substr_count($single,'aria-disabled="true"')===4 && !str_contains($single,'<a '),'Single-page directions not disabled');
$middle=renderCmsListPagination('Pages',5,10,$url);
pagerCheck(str_contains($middle,'aria-label="Page 5"')&&str_contains($middle,'p=6')&&str_contains($middle,'&amp;q=A%26B'),'Numbered links lost state');
pagerCheck(str_contains($middle,'…')&&str_contains($middle,'First')&&str_contains($middle,'Last'),'Long-list page range missing');
$empty=renderCmsListPagination('Pages',0,0,$url);pagerCheck(str_contains($empty,'aria-label="Page 1"'),'Empty list pager invalid');
echo "PASS: visible one-page and empty-list pagination, disabled boundaries, page numbers/ranges and preserved query parameters.\n";
