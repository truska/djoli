<?php
// Apache sends legacy PHP requests here, including scripts without a bootstrap.
ob_start();
$_cmsEntryRoot=realpath(__DIR__);
$_cmsEntryPath=rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '',PHP_URL_PATH));
if(!str_starts_with($_cmsEntryPath,'/wccms/') || str_contains($_cmsEntryPath,chr(0))
    || !preg_match('~\A(/wccms/(.+?\.php))(/.*)?\z~iD',$_cmsEntryPath,$_cmsEntryMatch)){
    http_response_code(404);exit;
}
$_cmsEntryTarget=realpath(__DIR__.'/'.$_cmsEntryMatch[2]);
if(!$_cmsEntryTarget || !str_starts_with($_cmsEntryTarget,$_cmsEntryRoot.DIRECTORY_SEPARATOR)
    || !is_file($_cmsEntryTarget) || $_cmsEntryTarget===__FILE__){http_response_code(404);exit;}
$_SERVER['SCRIPT_NAME']='/wccms/'.str_replace(DIRECTORY_SEPARATOR,'/',substr($_cmsEntryTarget,strlen($_cmsEntryRoot)+1));
$_SERVER['PHP_SELF']=$_cmsEntryPath;
$_SERVER['SCRIPT_FILENAME']=$_cmsEntryTarget;
$_SERVER['PATH_INFO']=$_cmsEntryMatch[3] ?? '';
require __DIR__.'/../../private/bootstrap.php';
// Keep relative includes and form URLs compatible for Tech users of old screens.
chdir(dirname($_cmsEntryTarget));
require $_cmsEntryTarget;
