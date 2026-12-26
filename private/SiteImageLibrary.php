<?php
require_once __DIR__.'/SiteHeaderSettings.php';
final class SiteImageLastRequired extends RuntimeException {}
final class SiteImageLibrary
{
    public const MAX_IMAGES=20;
    public function __construct(private PDO $db, private ?string $root=null) {}
    public function ensureRows(): void
    {
        foreach(['header','background'] as $kind){
            $settings=$this->read($kind);
            DB::run($this->db,'INSERT IGNORE INTO cms_site_settings (name,value) VALUES (?,?)',[$kind,json_encode($settings,JSON_THROW_ON_ERROR)]);
        }
    }
    public function read(string $kind, bool $lock=false): array
    {
        if(!in_array($kind,['header','background'],true))throw new RuntimeException('Choose Header or Background.');
        return $kind==='header'?siteHeaderSettings($this->db,$lock):siteBackgroundSettings($this->db,$lock);
    }
    public static function revision(array $settings): string { return hash('sha256',json_encode($settings,JSON_THROW_ON_ERROR)); }
    public function saveGlobal(array $input): void
    {
        if(!$this->db->inTransaction())throw new RuntimeException('Settings need an active save transaction.');
        $current=siteGlobalSettings($this->db,null,true);
        if(!is_string($input['revision'] ?? null)||!hash_equals(self::revision($current),$input['revision']))throw new RuntimeException('Global settings changed in another window. Reload before saving.');
        $values=[];
        foreach(['email','signup_url','facebook_url','tagline'] as $key){
            if(!is_string($input[$key] ?? null))throw new RuntimeException('Please complete the global settings fields.');
            $values[$key]=trim($input[$key]);
        }
        foreach(['address1'=>160,'address2'=>160,'town'=>96,'county'=>96,'postcode'=>32] as $key=>$maximum){
            $value=$input[$key] ?? $current[$key];
            if(!is_string($value))throw new RuntimeException('Enter plain text for the address fields.');
            $value=trim($value);
            if(mb_strlen($value)>$maximum || preg_match('/[\r\n\x00]/',$value))throw new RuntimeException('Keep '.ucfirst($key).' on one line, within '.$maximum.' characters.');
            $values[$key]=$value;
        }
        if($values['email']!=='' && !filter_var($values['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid email address.');
        foreach(['signup_url','facebook_url'] as $key){
            $value=$values[$key];
            if($value==='')continue;
            $local=$key==='signup_url' && str_starts_with($value,'/') && !str_starts_with($value,'//');
            $web=filter_var($value,FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($value,PHP_URL_SCHEME) ?? ''),['https','http'],true);
            if(strlen($value)>2048 || preg_match('/[\x00-\x20\\\\]/',$value) || (!$local && !$web))throw new RuntimeException('Use a full http or https address'.($key==='signup_url'?' or a website path such as /signup':'').'.');
        }
        if(mb_strlen($values['tagline'])>160)throw new RuntimeException('Keep the tagline within 160 characters.');
        foreach(['prefEmail'=>'email','prefMailchimpURL'=>'signup_url','prefFacebookURL'=>'facebook_url','prefAddress1'=>'address1','prefAddress2'=>'address2','prefTown'=>'town','prefCounty'=>'county','prefPostcode'=>'postcode'] as $name=>$key)DB::run($this->db,'UPDATE preferences SET value=? WHERE name=?',[$values[$key],$name]);
        $header=siteHeaderSettings($this->db,true);$header['tagline']=$values['tagline'];
        DB::run($this->db,"UPDATE cms_site_settings SET value=? WHERE name='header'",[json_encode($header,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
        DB::run($this->db,"INSERT INTO cms_site_settings(name,value) VALUES ('global','{}') ON DUPLICATE KEY UPDATE value=VALUES(value)");
    }
    public function apply(string $kind, array $input, array $uploads=[]): array
    {
        if(!$this->db->inTransaction())throw new RuntimeException('Settings need an active save transaction.');
        $settings=$this->read($kind,true);
        if(!is_string($input['revision'] ?? null)||!hash_equals(self::revision($settings),$input['revision']))throw new RuntimeException('These images changed in another window. Reload Settings before trying again.');
        $action=$input['action'] ?? '';
        if($action==='text' && $kind==='header'){
            $tagline=trim((string)($input['tagline'] ?? ''));
            if(mb_strlen($tagline)>160)throw new RuntimeException('Keep the tagline within 160 characters.');
            $settings['tagline']=$tagline;
        }elseif($action==='upload'){
            if(!$uploads)throw new RuntimeException('Choose one or more images to upload.');
            if(count($settings['images'])+count($uploads)>self::MAX_IMAGES)throw new RuntimeException('Keep up to '.self::MAX_IMAGES.' images in this list. Remove an unused image before adding more.');
            foreach($uploads as $image)$settings['images'][]=$image;
        }else{
            $index=array_search((string)($input['image_id'] ?? ''),array_column($settings['images'],'id'),true);
            if($index===false)throw new RuntimeException('This image is no longer in the list. Reload Settings.');
            if($action==='remove')array_splice($settings['images'],$index,1);
            elseif($action==='publication'){
                if(!in_array($input['published'] ?? '',['Yes','No'],true))throw new RuntimeException('Choose a publication status.');
                $settings['images'][$index]['published']=$input['published']==='Yes';
            }elseif($action==='description'){
                $description=trim((string)($input['description'] ?? ''));
                if(mb_strlen($description)>256)throw new RuntimeException('Keep the image description within 256 characters.');
                $settings['images'][$index]['alt']=$description;
            }else throw new RuntimeException('Choose an image action.');
            if($kind==='header' && in_array($action,['remove','publication'],true) && !sitePublishedImages($settings,$this->root)){
                throw new SiteImageLastRequired('Upload and publish a new header image before deleting or unpublishing the last published image.');
            }
        }
        DB::run($this->db,'UPDATE cms_site_settings SET value=? WHERE name=?',[json_encode($settings,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$kind]);
        return $settings;
    }
}
