<?php
require __DIR__.'/../../private/bootstrap.php';
require __DIR__.'/controllers/cmsUser.php';
require __DIR__.'/../../private/CmsImages.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function imageUploadReply(int $code,array $data): void { http_response_code($code);echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);exit; }
$library=new CmsImages($conn);
try{
    if($_SERVER['REQUEST_METHOD']!=='POST')imageUploadReply(405,['error'=>'Use Select images to upload an image.']);
    if(!isset($_SESSION['useremail']))imageUploadReply(401,['error'=>'Please sign in again before uploading.']);
    $cmsUser=new CMSUser($_SESSION['useremail']);$role=$cmsUser->getUserRole();
    if(!is_string($_POST['csrf'] ?? null) || !isset($_SESSION['simple_pages_csrf']) || !hash_equals($_SESSION['simple_pages_csrf'],$_POST['csrf']))imageUploadReply(403,['error'=>'Your editing session has expired, or this image exceeds the server upload limit. Reopen the section and try again.']);
    $draft=$_POST['draft'] ?? '';
    if(!is_string($draft) || !preg_match('/^[a-f0-9]{48}$/D',$draft) || !isset($_SESSION['image_drafts'][$draft]))imageUploadReply(403,['error'=>'Reopen the editor before uploading images.']);
    $context=$_SESSION['image_drafts'][$draft];
    if($context['created']<time()-86400)imageUploadReply(403,['error'=>'This image editing session has expired. Reopen the editor.']);
    $kind=$context['kind'] ?? 'content';
    if(!in_array($kind,['content','blog','mix'],true))throw new RuntimeException('This image location is not available.');
    $formId=['content'=>8,'blog'=>21,'mix'=>25][$kind];
    $access=DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=? AND m.url='recordViewv4.php' AND m.showonweb='Yes' AND r.level<=? LIMIT 1",[$formId,(int)($role['level'] ?? -1)])->fetch();
    if(!$cmsUser->getUser() || !$access)imageUploadReply(403,['error'=>'You do not have permission to upload images here.']);
    if($context['section']){
        $record=$kind==='mix' ? DB::query("SELECT id FROM feeds WHERE id=? AND mediatype='musicmix' AND archived=0",[$context['section']])->fetch() : ($kind==='blog' ? DB::query('SELECT id FROM blog WHERE id=? AND archived=0',[$context['section']])->fetch() : DB::query('SELECT id FROM content WHERE id=? AND page=? AND archived=0',[$context['section'],$context['page']])->fetch());
        if(!$record)throw new RuntimeException('This item has moved or is no longer available. Reopen it before uploading.');
    }else{
        $canAdd=DB::query("SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=? AND m.url='recordAddv4.php' AND m.showonweb='Yes' AND r.level<=? LIMIT 1",[$formId,(int)($role['level'] ?? -1)])->fetch();
        if(!$canAdd)imageUploadReply(403,['error'=>'You do not have permission to add this item.']);
    }
    $library=new CmsImages($conn,null,$kind);
    $profile=$library->profile();
    $file=$_FILES['image'] ?? null;
    if(!$file || !is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null))throw new RuntimeException('No image was received. Try selecting it again.');
    if(($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException(in_array($file['error'],[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?'This image exceeds the upload limit. Please choose a smaller version.':'The image upload was interrupted. Please try again.');
    if(!is_uploaded_file($file['tmp_name']))throw new RuntimeException('The uploaded image could not be verified.');
    if((int)$file['size']>$library->uploadLimit($profile))throw new RuntimeException('This image exceeds the upload limit. Please choose a smaller version.');
    $staged=(int)DB::query("SELECT COUNT(*) FROM cms_image_asset WHERE draft_token=? AND owner_key=? AND state='staged'",[$draft,CmsImages::owner()])->fetchColumn();
    if($staged>=max(20,(int)$profile['max_images']*2))throw new RuntimeException('This editing session has reached its upload limit. Save your changes and reopen the editor to add more images.');
    $library->cleanExpired();
    $asset=$library->createAsset($file['tmp_name'],$file['name'],$kind,$draft,CmsImages::owner());
    $library->retainFiles();
    imageUploadReply(200,['image'=>$library->descriptor($asset,'u:'.$asset['id'])]);
}catch(Throwable $exception){
    $library->discardFiles();
    $message=$exception instanceof RuntimeException && !($exception instanceof PDOException) ? $exception->getMessage() : 'This image could not be processed. Please try another image.';
    if($exception instanceof PDOException)error_log('CMS image upload database error: '.$exception->getCode());
    imageUploadReply(422,['error'=>$message]);
}
