<?php
/** Configurable image assets; gallery rows attach assets to CMS records. */
class CmsImages
{
    private PDO $db;
    private string $root;
    private array $createdFiles = [];
    private string $kind;
    private int $formId;
    private string $table;
    private string $galleryName;
    private string $legacyFolder;
    public function __construct(PDO $db, ?string $root = null, string $kind = 'content')
    {
        if(!in_array($kind,['content','blog','mix'],true))throw new InvalidArgumentException('Unknown image location.');
        $this->kind=$kind;$this->formId=['content'=>8,'blog'=>21,'mix'=>25][$kind];
        $this->table=$kind==='mix'?'feeds':$kind;$this->galleryName=$this->table;
        $this->legacyFolder='images/'.($kind==='mix'?'content':$kind).'/';
        $this->db = $db;
        $this->root = $root ?? dirname(__DIR__) . '/web/filestore/';
    }
    private function query(string $sql, array $args = []): PDOStatement { return DB::run($this->db,$sql,$args); }
    public function profile(?string $id = null): array
    {
        $id=$id ?? $this->kind;
        $profile = $this->query('SELECT * FROM cms_image_profile WHERE id=?',[$id])->fetch();
        if (!$profile || !preg_match('/^[a-z0-9_-]+$/D',$profile['folder'])) { throw new RuntimeException('The image location is not configured.'); }
        $profile['sizes'] = $this->query('SELECT name,max_width FROM cms_image_size WHERE profile_id=? AND enabled=1 ORDER BY max_width,name',[$id])->fetchAll();
        if (!$profile['sizes'] || (int)$profile['quality']<1 || (int)$profile['quality']>100) { throw new RuntimeException('The image sizes or quality are not configured.'); }
        foreach ($profile['sizes'] as $size) {
            if (!preg_match('/^[a-z0-9_-]{1,16}$/D',$size['name']) || (int)$size['max_width']<1 || (int)$size['max_width']>8192) { throw new RuntimeException('An image size is not valid.'); }
        }
        return $profile;
    }
    public static function owner(): string { return hash('sha256',session_id()); }
    public static function iniBytes(string $value): int
    {
        $value=trim($value); $number=(float)$value;
        return (int)($number * (['g'=>1073741824,'m'=>1048576,'k'=>1024][strtolower(substr($value,-1))] ?? 1));
    }
    public function uploadLimit(array $profile): int
    {
        $limits=[(int)$profile['max_bytes']];
        foreach (['upload_max_filesize','post_max_size'] as $option) { $limit=self::iniBytes(ini_get($option)); if($limit>0)$limits[]=$limit; }
        return min($limits);
    }
    private function path(string $relative): string
    {
        if (!str_starts_with($relative,'images/') || str_contains($relative,chr(0)) || str_contains($relative,'\\')) { throw new RuntimeException('The image path is not valid.'); }
        foreach(explode('/',$relative) as $part){if(in_array($part,['','.','..'],true))throw new RuntimeException('The image path is not valid.');}
        $path=$this->root.$relative;$root=realpath($this->root);
        foreach([realpath($path),realpath(dirname($path))] as $resolved){if($root && $resolved!==false && $resolved!==$root && !str_starts_with($resolved,$root.DIRECTORY_SEPARATOR))throw new RuntimeException('The image path is outside the image store.');}
        return $path;
    }
    private function ensureFolder(string $path): void
    {
        if (!is_dir($path) && !mkdir($path,0775,true) && !is_dir($path)) { throw new RuntimeException('The image folder could not be created.'); }
        if (!is_writable($path)) { throw new RuntimeException('The image folder is not writable.'); }
    }
    private function gifFrames(string $path): int
    {
        $data=file_get_contents($path); $length=strlen($data); if($length<13)return 0;
        $position=13; $packed=ord($data[10]); if($packed & 128)$position+=3*(1 << (($packed & 7)+1)); $frames=0;
        while($position<$length){
            $marker=ord($data[$position++]);
            if($marker===59)break;
            if($marker===44){
                if($position+9>$length)break;
                $packed=ord($data[$position+8]);$position+=9;
                if($packed & 128)$position+=3*(1 << (($packed & 7)+1));
                $position++; if(++$frames>1)return $frames;
            }elseif($marker===33){$position++;}else{break;}
            while($position<$length){$size=ord($data[$position++]);if(!$size)break;$position+=$size;}
        }
        return $frames;
    }
    public function createAsset(string $source, string $name, string $profileId, string $draft, string $owner): array
    {
        $profile=$this->profile($profileId);
        if(!is_file($source) || filesize($source)<1 || filesize($source)>(int)$profile['max_bytes'])throw new RuntimeException('The image is empty or exceeds the upload limit.');
        $info=@getimagesize($source);
        $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($source);
        if(!$info || !isset($types[$mime]) || ($info['mime'] ?? '')!==$mime)throw new RuntimeException('Choose a JPEG, PNG, WebP or GIF image.');
        $pixels=(int)$info[0]*(int)$info[1];
        $memory=self::iniBytes(ini_get('memory_limit'));
        if($pixels<1 || $pixels>(int)$profile['max_pixels'] || ($memory>0 && memory_get_usage(true)+$pixels*12+16777216>$memory))throw new RuntimeException('This image has too many pixels. Please choose a smaller version.');
        if($mime==='image/gif' && $this->gifFrames($source)>1)throw new RuntimeException('Animated GIFs are not supported. Please choose a still image.');
        $image=@imagecreatefromstring(file_get_contents($source));
        if(!$image)throw new RuntimeException('This image could not be read. Please choose a still image.');
        $before=count($this->createdFiles);
        try {
            imagealphablending($image,false);imagesavealpha($image,true);
            if($mime==='image/jpeg' && function_exists('exif_read_data')){
                $exif=@exif_read_data($source);$orientation=(int)($exif['Orientation'] ?? 1);
                if(in_array($orientation,[2,4,5,7],true))imageflip($image,IMG_FLIP_HORIZONTAL);
                $angle=[3=>180,4=>180,5=>90,6=>-90,7=>-90,8=>90][$orientation] ?? 0;
                if($angle){$rotated=imagerotate($image,$angle,0);if(!$rotated)throw new RuntimeException('The image rotation failed.');imagedestroy($image);$image=$rotated;}
            }
            $width=imagesx($image);$height=imagesy($image);$id=bin2hex(random_bytes(16));
            $base='images/'.$profile['folder'].'/';
            $original=$base.'originals/'.$id.'.'.$types[$mime];
            $this->ensureFolder(dirname($this->path($original)));$this->createdFiles[]=$original;
            if(!copy($source,$this->path($original)))throw new RuntimeException('The original image could not be saved.');
            chmod($this->path($original),0644);
            $variants=[];$generated=[];
            foreach($profile['sizes'] as $size){
                $targetWidth=min($width,(int)$size['max_width']);$targetHeight=max(1,(int)round($height*$targetWidth/$width));
                if(isset($generated[$targetWidth])){$variants[$size['name']]=$generated[$targetWidth];continue;}
                $resized=imagecreatetruecolor($targetWidth,$targetHeight);
                imagealphablending($resized,false);imagesavealpha($resized,true);
                imagefill($resized,0,0,imagecolorallocatealpha($resized,0,0,0,127));
                imagecopyresampled($resized,$image,0,0,0,0,$targetWidth,$targetHeight,$width,$height);
                $relative=$base.$size['name'].'/'.$id.'.webp';$this->ensureFolder(dirname($this->path($relative)));$this->createdFiles[]=$relative;
                try { if(!imagewebp($resized,$this->path($relative),(int)$profile['quality']))throw new RuntimeException('An image size could not be saved.'); } finally { imagedestroy($resized); }
                chmod($this->path($relative),0644);
                $variants[$size['name']]=['path'=>$relative,'width'=>$targetWidth,'height'=>$targetHeight];$generated[$targetWidth]=$variants[$size['name']];
            }
            $name=mb_substr(basename(str_replace('\\','/',$name)),0,255,'UTF-8');
            $this->query('INSERT INTO cms_image_asset (id,profile_id,upload_name,mime,width,height,original_path,variants_json,owner_key,draft_token) VALUES (?,?,?,?,?,?,?,?,?,?)',[$id,$profileId,$name,$mime,$width,$height,$original,json_encode($variants,JSON_THROW_ON_ERROR),$owner,$draft]);
            return $this->asset($id);
        } catch(Throwable $exception){
            foreach(array_splice($this->createdFiles,$before) as $relative){@unlink($this->path($relative));}
            throw $exception;
        } finally { imagedestroy($image); }
    }
    public function asset(string $id): array
    {
        $row=$this->query('SELECT * FROM cms_image_asset WHERE id=?',[$id])->fetch();
        if(!$row)throw new RuntimeException('An image is no longer available.');
        return $row;
    }
    public function retainFiles(): void { $this->createdFiles=[]; }
    public function discardFiles(): void { foreach($this->createdFiles as $path){@unlink($this->path($path));}$this->createdFiles=[]; }
    public function variants(array $asset): array
    {
        $variants=json_decode($asset['variants_json'],true,512,JSON_THROW_ON_ERROR);
        uasort($variants,static fn($a,$b)=>$a['width']<=>$b['width']);return $variants;
    }
    public function descriptor(array $asset, string $id, string $alt='', string $caption='', bool $published=true): array
    {
        $variants=$this->variants($asset);$first=reset($variants);$last=end($variants);
        $display=$variants['md'] ?? $last;
        return ['id'=>$id,'url'=>'/filestore/'.$first['path'],'display'=>'/filestore/'.$display['path'],'large'=>'/filestore/'.$last['path'],'width'=>(int)$display['width'],'height'=>(int)$display['height'],'variants'=>$variants,'filename'=>$asset['upload_name'],'alt'=>$alt,'caption'=>$caption,'published'=>$published];
    }
    private function legacyPath(string $name, ?string $folder=null): ?string
    {
        if(basename($name)!==$name || $name==='')return null;
        $folder=trim($folder ?? $this->legacyFolder,'/');
        $best=null;$largest=-1;
        foreach([$folder.'/originals/'.$name,$folder.'/'.$name,$folder.'/lg/'.$name,$folder.'/md/'.$name,$folder.'/st-'.$name,$folder.'/sm/'.$name,$folder.'/xs/'.$name] as $path){
            try{if(is_file($this->path($path))){$size=@getimagesize($this->path($path));$pixels=$size?(int)$size[0]*(int)$size[1]:0;if($pixels>$largest){$best=$path;$largest=$pixels;}}}catch(RuntimeException $e){}
        }
        return $best;
    }
    private function externalArtwork(string $value): ?string
    {
        if($this->kind!=='mix' || strlen($value)>255)return null;
        $url=parse_url($value);
        if(!$url || !in_array(strtolower($url['scheme'] ?? ''),['http','https'],true) || !in_array(strtolower($url['host'] ?? ''),['thumbnailer.mixcloud.com','images.mixcloud.com'],true) || isset($url['user']) || isset($url['pass']) || isset($url['port']) || preg_match('/[\x00-\x20]/',$value))return null;
        return 'https://'.strtolower($url['host']).($url['path'] ?? '/').(isset($url['query'])?'?'.$url['query']:'');
    }
    private function legacyItem(string $name,string $folder,string $id,string $alt='',string $caption='',bool $published=true): array
    {
        $external=$this->externalArtwork($name);
        if($external)return ['id'=>$id,'url'=>$external,'display'=>$external,'large'=>$external,'filename'=>'Linked Mixcloud artwork','alt'=>$alt,'caption'=>$caption,'published'=>$published,'cover'=>false,'coverOnly'=>false];
        $path=$this->legacyPath($name,$folder);$folder=trim($folder,'/');$small=$path;$display=$path;$large=$path;
        foreach(['xs','sm'] as $size){try{if(is_file($this->path($folder.'/'.$size.'/'.$name)))$small=$folder.'/'.$size.'/'.$name;}catch(RuntimeException $e){}}
        foreach(['md','lg'] as $size){try{if(is_file($this->path($folder.'/'.$size.'/'.$name))){if($size==='md')$display=$folder.'/'.$size.'/'.$name;else $large=$folder.'/'.$size.'/'.$name;}}catch(RuntimeException $e){}}
        return ['id'=>$id,'url'=>$small?'/filestore/'.$small:'','display'=>$display?'/filestore/'.$display:'','large'=>$large?'/filestore/'.$large:'','filename'=>$name,'alt'=>$alt,'caption'=>$caption,'published'=>$published,'cover'=>false,'coverOnly'=>false];
    }
    public function snapshot(int $sectionId, bool $lock=false): array
    {
        $fields=$this->kind==='blog'?'image,imagebanner':'image';
        $record=$sectionId ? $this->query('SELECT '.$fields.' FROM `'.$this->table.'` WHERE id=?'.($this->kind==='mix'?" AND mediatype='musicmix'":''),[$sectionId])->fetch() : [];
        $legacy=(string)($record['image'] ?? '');$banner=(string)($record['imagebanner'] ?? '');
        $rows=$sectionId ? $this->query("SELECT * FROM gallery WHERE record_id=? AND form_name=? AND archived=0 ORDER BY sort,id".($lock?' FOR UPDATE':''),[$sectionId,$this->galleryName])->fetchAll() : [];
        return ['legacy'=>$legacy,'banner'=>$banner,'rows'=>$rows,'revision'=>hash('sha256',json_encode([$legacy,$banner,$rows]))];
    }
    public function items(array $snapshot): array
    {
        $items=[];$bannerMatched=false;
        foreach($snapshot['rows'] as $row){
            if($row['asset_id'])$item=$this->descriptor($this->asset($row['asset_id']),'g:'.$row['id'],$row['alttag'],$row['caption'],$row['showonweb']==='Yes');
            else $item=$this->legacyItem($row['image'],$row['folder_name'] ?: $this->legacyFolder,'g:'.$row['id'],$row['alttag'],$row['caption'],$row['showonweb']==='Yes');
            $item['cover']=(bool)($row['is_cover'] ?? false);$item['coverOnly']=(bool)($row['cover_only'] ?? false);
            if($this->kind==='blog' && ($snapshot['banner'] ?? '')!=='' && $snapshot['banner']===$row['image'] && !$bannerMatched){$item['cover']=true;$bannerMatched=true;}
            $items[]=$item;
        }
        if($snapshot['legacy']!=='')$items[]=$this->legacyItem($snapshot['legacy'],$this->legacyFolder,'legacy');
        if($this->kind==='blog' && ($snapshot['banner'] ?? '')!=='' && !$bannerMatched){$item=$this->legacyItem($snapshot['banner'],'images/blog/','legacy:banner');$item['cover']=true;$item['coverOnly']=true;$items[]=$item;}
        if($this->kind==='blog' && !array_filter($items,static fn($item)=>$item['cover'])){foreach($items as &$item){if($item['published']){$item['cover']=true;break;}}unset($item);}
        return $items;
    }
    public function editorItems(array $manifest, array $snapshot, string $draft, string $owner): array
    {
        $known=[];foreach($this->items($snapshot) as $item)$known[$item['id']]=$item;
        $items=[];
        foreach($manifest as $entry){
            if(!is_array($entry) || !is_string($entry['id'] ?? null))throw new RuntimeException('The image selection is not valid.');
            $id=$entry['id'];
            if(isset($known[$id]))$item=$known[$id];
            elseif(preg_match('/^u:([a-f0-9]{32})$/D',$id,$match)){
                $asset=$this->asset($match[1]);
                if($asset['state']!=='staged' || $asset['profile_id']!==$this->kind || !hash_equals($asset['draft_token'],$draft) || !hash_equals($asset['owner_key'],$owner))throw new RuntimeException('An uploaded image belongs to another editing session.');
                $item=$this->descriptor($asset,$id);
            }else{throw new RuntimeException('An image is no longer available here. Please reopen the editor.');}
            foreach(['alt','caption'] as $field){if(!is_string($entry[$field] ?? null) || mb_strlen($entry[$field],'UTF-8')>255)throw new RuntimeException('Image descriptions and captions must be 255 characters or fewer.');$item[$field]=$entry[$field];}
            if(!is_bool($entry['published'] ?? null))throw new RuntimeException('An image publication setting is not valid.');
            $item['published']=$entry['published'];
            if($this->kind==='blog'){
                foreach(['cover','coverOnly'] as $flag){if(!is_bool($entry[$flag] ?? null))throw new RuntimeException('An image cover setting is not valid.');$item[$flag]=$entry[$flag];}
            }
            $items[]=$item;
        }
        return $items;
    }
    public function apply(int $sourceId,int $targetId,array $manifest,string $revision,string $draft,string $owner): void
    {
        $snapshot=$this->snapshot($sourceId,true);
        if(!hash_equals($snapshot['revision'],$revision))throw new RuntimeException('The images have changed since you opened this editor. Your changes have not been saved. Please reopen it.');
        $profile=$this->profile();
        if(count($manifest)>(int)$profile['max_images'])throw new RuntimeException('Too many images are selected. Remove an image before saving.');
        $items=$this->editorItems($manifest,$snapshot,$draft,$owner);$ids=array_column($items,'id');
        if(count($ids)!==count(array_unique($ids)))throw new RuntimeException('The same image was included more than once.');
        if($this->kind==='blog' && count(array_filter($items,static fn($item)=>$item['cover']))>1)throw new RuntimeException('Choose just one cover image.');
        // A text-only save must not migrate legacy images or write image files.
        // Keep revision, ownership and manifest validation above this fast path.
        $editableKeys=array_flip(['id','alt','caption','published','cover','coverOnly']);
        $selection=static fn($list)=>array_map(static fn($item)=>array_intersect_key($item,$editableKeys),$list);
        if($sourceId===$targetId && $selection($items)===$selection($this->items($snapshot))) return;

        $rows=[];foreach($snapshot['rows'] as $row)$rows['g:'.$row['id']]=$row;
        $assets=[];
        foreach($items as $item){
            $external=null;$asset=null;$retainedLegacy=null;
            if(str_starts_with($item['id'],'u:'))$asset=$this->asset(substr($item['id'],2));
            elseif(!empty($rows[$item['id']]['asset_id']))$asset=$this->asset($rows[$item['id']]['asset_id']);
            else{
                $old=$rows[$item['id']] ?? null;
                $oldName=$old?$old['image']:($item['id']==='legacy:banner'?$snapshot['banner']:$snapshot['legacy']);
                $external=$this->externalArtwork($oldName);
                if(!$external){
                    $path=$this->legacyPath($oldName,$old?($old['folder_name'] ?: $this->legacyFolder):$this->legacyFolder);
                    if(!$path){
                        if($this->kind==='mix' && basename($oldName)===$oldName && strlen($oldName)<=255){$retainedLegacy=['name'=>$oldName,'folder'=>$old?($old['folder_name'] ?: $this->legacyFolder):$this->legacyFolder];}
                        else throw new RuntimeException('An existing image file is missing. Remove that image from the selection or restore its file before saving.');
                    }else{$asset=$this->createAsset($this->path($path),$item['filename'],$this->kind,$draft,$owner);}
                }
            }
            $assets[]=[$asset,$item,$external,$retainedLegacy];
        }
        $keep=[];
        if($sourceId===$targetId){foreach($items as $item){if(isset($rows[$item['id']]))$keep[]=(int)$rows[$item['id']]['id'];}}
        $archive="UPDATE gallery SET archived=1 WHERE record_id=? AND form_name=? AND archived=0";
        if($keep)$archive.=' AND id NOT IN ('.implode(',',array_fill(0,count($keep),'?')).')';
        $this->query($archive,array_merge([$targetId,$this->galleryName],$keep));
        foreach($assets as $position=>[$asset,$item,$external,$retainedLegacy]){
            if($asset){$variants=$this->variants($asset);$display=$variants['md'] ?? end($variants);$filename=basename($display['path']);$folder=dirname($display['path']).'/';}
            elseif($retainedLegacy){$filename=$retainedLegacy['name'];$folder=$retainedLegacy['folder'];}
            else{$filename=$external;$folder='';}
            $assetId=$asset['id'] ?? null;
            if($sourceId===$targetId && isset($rows[$item['id']])){
                $this->query('UPDATE gallery SET alttag=?,caption=?,sort=?,showonweb=?,asset_id=?,image=?,folder_name=?,is_cover=?,cover_only=? WHERE id=? AND record_id=?',[$item['alt'],$item['caption'],($position+1)*10,$item['published']?'Yes':'No',$assetId,$filename,$folder,!empty($item['cover'])?1:0,!empty($item['coverOnly'])?1:0,(int)$rows[$item['id']]['id'],$targetId]);
            }else{
                $this->query("INSERT INTO gallery (record_id,form_id,form_name,name,title,alttag,caption,date,image,folder_name,slug,keyword,sort,showonweb,asset_id,is_cover,cover_only) VALUES (?,?,?,?,?,?,?,NOW(),?,?,?,?,?,?,?,?,?)",[$targetId,$this->formId,$this->galleryName,$asset['upload_name'] ?? ($external?'Mixcloud artwork':$item['filename']),'',$item['alt'],$item['caption'],$filename,$folder,'','',($position+1)*10,$item['published']?'Yes':'No',$assetId,!empty($item['cover'])?1:0,!empty($item['coverOnly'])?1:0]);
            }
            if($asset)$this->query("UPDATE cms_image_asset SET state='ready' WHERE id=?",[$assetId]);
        }
        $clearLegacy = "UPDATE `".$this->table."` SET image=''" . ($this->kind==='blog' ? ',imagebanner=NULL' : '') . ' WHERE id=?';
        $this->query($clearLegacy,[$targetId]);
    }
    public function cleanExpired(): void
    {
        $rows=$this->query("SELECT a.* FROM cms_image_asset a WHERE state='staged' AND created < DATE_SUB(NOW(),INTERVAL 1 DAY) AND NOT EXISTS (SELECT 1 FROM gallery g WHERE g.asset_id=a.id) LIMIT 30")->fetchAll();
        foreach($rows as $asset){
            $paths=[$asset['original_path']];foreach($this->variants($asset) as $variant)$paths[]=$variant['path'];
            foreach(array_unique($paths) as $relative){@unlink($this->path($relative));}
            $this->query("DELETE FROM cms_image_asset WHERE id=? AND state='staged'",[$asset['id']]);
        }
    }
}
