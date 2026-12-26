<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';require __DIR__.'/../../../private/SiteImageLibrary.php';
function imageSettingCheck(bool $ok,string $message): void{if(!$ok)throw new RuntimeException($message);}
$db=DB::connection();$root=sys_get_temp_dir().'/djoli-image-settings-'.bin2hex(random_bytes(6)).'/';mkdir($root,0700);
file_put_contents($root.'one.jpg','fixture');file_put_contents($root.'two.webp','fixture');
$library=new SiteImageLibrary($db,$root);$before=DB::query('SELECT name,value FROM cms_site_settings ORDER BY name')->fetchAll();
$beforePreferences=DB::query("SELECT name,value FROM preferences WHERE name IN ('prefEmail','prefMailchimpURL','prefFacebookURL','prefAddress1','prefAddress2','prefTown','prefCounty','prefPostcode') ORDER BY name")->fetchAll();
$one=['id'=>'one','file'=>'one.jpg','name'=>'One','alt'=>'First image','published'=>true];$two=['id'=>'two','file'=>'two.webp','name'=>'Two','alt'=>'Second image','published'=>true];
$db->beginTransaction();
try{
 foreach(['header','background'] as $kind)DB::query('UPDATE cms_site_settings SET value=? WHERE name=?',[json_encode(['tagline'=>'Test tagline','image'=>'','alt'=>'','images'=>$kind==='header'?[$one]:[]]),$kind]);
 $apply=static function(string $kind,array $input,array $uploads=[])use($library):array{return $library->apply($kind,['revision'=>SiteImageLibrary::revision($library->read($kind))]+$input,$uploads);};
 imageSettingCheck(sitePickImage($library->read('background'),$root)===null,'Empty background did not hide image');
 $apply('background',['action'=>'upload'],[$one]);imageSettingCheck(sitePickImage($library->read('background'),$root)['id']==='one','Single background not selected');
 $apply('background',['action'=>'upload'],[$two]);$seen=[];for($i=0;$i<80;$i++)$seen[sitePickImage($library->read('background'),$root)['id']]=true;
 imageSettingCheck(count($seen)===2,'Random selection did not use both backgrounds');
 $apply('background',['action'=>'publication','image_id'=>'one','published'=>'No']);imageSettingCheck(sitePickImage($library->read('background'),$root)['id']==='two','Unpublished image was selected');
 $apply('background',['action'=>'publication','image_id'=>'two','published'=>'No']);imageSettingCheck(sitePickImage($library->read('background'),$root)===null,'All unpublished backgrounds did not hide image');
 foreach(['one','two'] as $id)$apply('background',['action'=>'remove','image_id'=>$id]);imageSettingCheck($library->read('background')['images']===[],'Background removal failed');
 foreach(['remove','publication'] as $action){$blocked=false;try{$apply('header',['action'=>$action,'image_id'=>'one','published'=>'No']);}catch(SiteImageLastRequired $e){$blocked=true;}imageSettingCheck($blocked,'Last header '.$action.' was allowed');}
 $apply('header',['action'=>'upload'],[$two]);
 $seen=[];for($i=0;$i<80;$i++)$seen[sitePickImage($library->read('header'),$root)['id']]=true;imageSettingCheck(count($seen)===2,'Multiple headers were not used');
 $apply('header',['action'=>'remove','image_id'=>'one']);
 $apply('header',['action'=>'description','image_id'=>'two','description'=>'Accessible second photo']);imageSettingCheck(sitePickImage($library->read('header'),$root)['alt']==='Accessible second photo','Selected image description lost');
 $stale=SiteImageLibrary::revision($library->read('header'));$apply('header',['action'=>'description','image_id'=>'two','description'=>'Changed']);$blocked=false;
 try{$library->apply('header',['revision'=>$stale,'action'=>'remove','image_id'=>'two']);}catch(RuntimeException $e){$blocked=true;}imageSettingCheck($blocked,'Stale settings overwrote a newer save');
 $globals=siteGlobalSettings($db);$headerImages=$library->read('header')['images'];
 $library->saveGlobal(['revision'=>SiteImageLibrary::revision($globals),'email'=>'hello@example.invalid','signup_url'=>'https://example.invalid/join','facebook_url'=>'https://www.facebook.com/example','tagline'=>'Updated global tagline']);
 $saved=siteGlobalSettings($db);imageSettingCheck($saved['email']==='hello@example.invalid'&&$saved['tagline']==='Updated global tagline','Global save failed');
 imageSettingCheck($library->read('header')['images']===$headerImages,'Global save changed header images');
 foreach(['javascript:alert(1)','//evil.example','https://example.invalid\\evil'] as $bad){$blocked=false;try{$library->saveGlobal(['revision'=>SiteImageLibrary::revision(siteGlobalSettings($db)),'email'=>'hello@example.invalid','signup_url'=>$bad,'facebook_url'=>'','tagline'=>'Test']);}catch(RuntimeException $e){$blocked=true;}imageSettingCheck($blocked,'Unsafe global URL accepted');}
 $library->saveGlobal(['revision'=>SiteImageLibrary::revision(siteGlobalSettings($db)),'email'=>'','signup_url'=>'','facebook_url'=>'','tagline'=>'']);
 $empty=siteGlobalSettings($db);imageSettingCheck($empty['signup_url']===''&&$empty['facebook_url']===''&&$empty['tagline']==='','Explicitly empty globals fell back to old content');
}finally{$db->rollBack();unlink($root.'one.jpg');unlink($root.'two.webp');rmdir($root);}
imageSettingCheck(DB::query('SELECT name,value FROM cms_site_settings ORDER BY name')->fetchAll()===$before,'Image tests changed settings');
imageSettingCheck(DB::query("SELECT name,value FROM preferences WHERE name IN ('prefEmail','prefMailchimpURL','prefFacebookURL','prefAddress1','prefAddress2','prefTown','prefCounty','prefPostcode') ORDER BY name")->fetchAll()===$beforePreferences,'Image tests changed preferences');
echo "PASS: empty/single/random backgrounds and headers; unpublished images excluded; last published header protected; descriptions; stale-save detection; global email/links/tagline; safe/blank URLs; unchanged source settings. All fixtures rolled back.\n";
