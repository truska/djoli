<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/CmsAccess.php';
function accessCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$rules=file(__DIR__.'/../.htaccess',FILE_IGNORE_NEW_LINES);$allow='';
foreach($rules as $rule){if(str_starts_with($rule,'RewriteRule ^(?:')){$allow=explode(' ',$rule)[1];break;}}
accessCheck($allow!=='','Missing new-CMS Apache allowlist');
foreach(CmsAccess::newRoutes() as $route){accessCheck(!CmsAccess::requiresTech('/wccms/'.$route),'New route blocked: '.$route);accessCheck((bool)preg_match('~'.$allow.'~',$route),'Apache rule missing route: '.$route);}
foreach(['recordViewv4.php','recordPreferences.php','admin-database-fields.php','upload.php','controllers/menu.php','controllers/menu.php/extra','not-a-new-screen.php'] as $route){accessCheck(CmsAccess::requiresTech('/wccms/'.$route),'Legacy route not restricted: '.$route);accessCheck(!preg_match('~'.$allow.'~',$route),'Apache permits legacy route: '.$route);}
accessCheck(!CmsAccess::requiresTech('/inside.php'),'Public site restricted');
accessCheck(CmsAccess::isTech(['userrole'=>'Tech','archived'=>0]),'Active Tech rejected');
foreach([null,['userrole'=>'User','archived'=>0],['userrole'=>'Admin','archived'=>0],['userrole'=>'Tech','archived'=>1],['userrole'=>'Admin','level'=>999,'archived'=>0]] as $account)accessCheck(!CmsAccess::isTech($account),'Non-Tech account granted technical access');
echo "PASS: new CMS allowlists match; legacy/nested/unknown PHP requires Tech; only active Tech qualifies; public site unaffected.\n";
