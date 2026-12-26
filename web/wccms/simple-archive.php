<?php
ob_start();$pageType='';$simpleDashboard=true;$customcss='';
require 'setting/main-top-files.php';require 'controllers/simpleArchive.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Use an Archive button to archive an item.');}
$kind=is_string($_POST['kind'] ?? null)?$_POST['kind']:'';
if(!$user || !cmsArchiveCan($conn,$USER->getUserRole(),$kind,$user)){http_response_code(403);exit('You do not have permission to archive this item.');}
$return=cmsArchiveReturn(is_string($_POST['return'] ?? null)?$_POST['return']:'');
try{
    if(!is_string($_POST['csrf'] ?? null)||empty($_SESSION['simple_archive_csrf'])||!hash_equals($_SESSION['simple_archive_csrf'],$_POST['csrf']))throw new RuntimeException('This request expired. Refresh the list and try again.');
    $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$id || !is_string($_POST['revision'] ?? null))throw new RuntimeException('Please choose an item to archive.');
    $conn->beginTransaction();cmsArchiveRecord($conn,$kind,$id,$_POST['revision']);$conn->commit();
    $_SESSION['simple_archive_notice']='Item archived and unpublished. Its content and files have been kept.';
}catch(Throwable $e){
    if($conn->inTransaction())$conn->rollBack();
    $_SESSION['simple_archive_error']=$e instanceof RuntimeException && !$e instanceof PDOException?$e->getMessage():'The item could not be archived. Please try again.';
}
header('Location: '.$return,true,303);exit;
