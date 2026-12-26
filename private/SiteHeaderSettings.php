<?php
/** Shared image libraries; legacy single-image settings are retained until first save. */
function siteSettingImages(array $settings, string $kind): array
{
    if (!isset($settings['images']) || !is_array($settings['images'])) {
        $file = $kind === 'header' ? (($settings['image'] ?? '') ?: 'dj-oli-header-profile-a.jpg') : 'bgdefault.jpg';
        if(!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._ -]*\.(?:jpe?g|png|webp)\z/iD',$file))$file=$kind==='header'?'dj-oli-header-profile-a.jpg':'bgdefault.jpg';
        return [['id'=>'original-'.$kind,'file'=>$file,'name'=>$kind==='header'?'Original header photo':'Original background','alt'=>$settings['alt'] ?? '', 'published'=>true]];
    }
    $images=[];
    foreach ($settings['images'] as $image) {
        if (!is_array($image) || !preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/D',(string)($image['id'] ?? ''))
            || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._ -]*\.(?:jpe?g|png|webp)\z/iD',(string)($image['file'] ?? ''))) continue;
        $images[]=['id'=>$image['id'],'file'=>$image['file'],'name'=>(string)($image['name'] ?? $image['file']),
            'alt'=>(string)($image['alt'] ?? ''),'published'=>in_array($image['published'] ?? false,[true,1,'Yes'],true)];
    }
    return $images;
}
function siteHeaderSettings(PDO $connection, bool $lock = false): array
{
    $row=DB::run($connection,"SELECT value FROM cms_site_settings WHERE name='header'".($lock?' FOR UPDATE':''))->fetchColumn();
    $settings=array_replace(['tagline'=>'Communication is life','image'=>'','alt'=>''],json_decode($row ?: '{}',true) ?: []);
    $settings['images']=siteSettingImages($settings,'header');
    return $settings;
}
function siteBackgroundSettings(PDO $connection, bool $lock = false): array
{
    $row=DB::run($connection,"SELECT value FROM cms_site_settings WHERE name='background'".($lock?' FOR UPDATE':''))->fetchColumn();
    $settings=json_decode($row ?: '{}',true) ?: [];
    $settings['images']=siteSettingImages($settings,'background');
    return $settings;
}
function sitePublishedImages(array $settings, ?string $root = null): array
{
    $root=$root ?? __DIR__.'/../web/filestore/images/content/';
    return array_values(array_filter($settings['images'] ?? [],static fn($image)=>!empty($image['published']) && is_file($root.$image['file'])));
}
function sitePickImage(array $settings, ?string $root = null): ?array
{
    $images=sitePublishedImages($settings,$root);
    return $images ? $images[random_int(0,count($images)-1)] : null;
}
function siteGlobalSettings(PDO $connection, ?array $preferences=null, bool $lock=false): array
{
    $header=siteHeaderSettings($connection,$lock);
    if($preferences===null)$preferences=DB::run($connection,"SELECT name,value FROM preferences WHERE name IN ('prefEmail','prefMailchimpURL','prefFacebookURL','prefAddress1','prefAddress2','prefTown','prefCounty','prefPostcode') ORDER BY name".($lock?' FOR UPDATE':''))->fetchAll(PDO::FETCH_KEY_PAIR);
    $configured=DB::run($connection,"SELECT value FROM cms_site_settings WHERE name='global'".($lock?' FOR UPDATE':''))->fetchColumn()!==false;
    return ['email'=>(string)($preferences['prefEmail'] ?? ''),'signup_url'=>(string)(($preferences['prefMailchimpURL'] ?? '') ?: ($configured?'':'/signup')),
        'facebook_url'=>(string)(($preferences['prefFacebookURL'] ?? '') ?: ($configured?'':'https://www.facebook.com/oli.peter.545')),'tagline'=>$header['tagline'],
        'address1'=>(string)($preferences['prefAddress1'] ?? ''),'address2'=>(string)($preferences['prefAddress2'] ?? ''),
        'town'=>(string)($preferences['prefTown'] ?? ''),'county'=>(string)($preferences['prefCounty'] ?? ''),'postcode'=>(string)($preferences['prefPostcode'] ?? '')];
}

function siteGlobalAddressLines(array $settings): array
{
    $lines=[];
    foreach(['address1','address2','town','county','postcode'] as $key){
        $value=trim((string)($settings[$key] ?? ''));
        if($value!=='')$lines[]=$value;
    }
    return $lines;
}
