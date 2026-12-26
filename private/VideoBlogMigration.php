<?php
require_once __DIR__.'/../web/wccms/controllers/simpleBlog.php';
require_once __DIR__.'/CmsImages.php';
/** One-way copies with provenance; callers commit/retain or roll back/discard together. */
class VideoBlogMigration
{
    private PDO $db;
    private CmsImages $images;
    public function __construct(PDO $db,?string $destinationRoot=null)
    {
        $this->db=$db;$this->images=new CmsImages($db,$destinationRoot,'blog');
    }
    public static function vimeoCode(array $source): ?string
    {
        if($source['mediasource']!=='vimeo')return null;
        $reference=trim($source['mediaref']);
        if(preg_match('~^[0-9]+/[a-zA-Z0-9]+$~D',$reference))$reference='https://vimeo.com/'.$reference;
        return simpleVimeoCode($reference);
    }
    public static function artworkPath(string $name): ?string
    {
        if($name==='' || basename($name)!==$name)return null;
        $root=realpath(__DIR__.'/../web/filestore/images/content');$best=null;$pixels=0;
        foreach(['originals/','','lg/','md/','sm/','xs/'] as $folder){
            $path=realpath($root.'/'.$folder.$name);
            if(!$path || !str_starts_with($path,$root.DIRECTORY_SEPARATOR) || !is_file($path))continue;
            $size=@getimagesize($path);if($size && $size[0]*$size[1]>$pixels){$best=$path;$pixels=$size[0]*$size[1];}
        }
        return $best;
    }
    public function run(): array
    {
        if(!$this->db->inTransaction())throw new RuntimeException('Migration requires a transaction.');
        $sources=DB::run($this->db,"SELECT * FROM feeds WHERE mediatype='video' AND archived=0 ORDER BY date,id FOR UPDATE")->fetchAll();
        $layout=(int)DB::run($this->db,"SELECT id FROM layout WHERE url='content-blog-stage.php' AND blog_detail=1 AND showonweb='Yes' AND archived=0 ORDER BY id LIMIT 1")->fetchColumn();
        if(!$layout)throw new RuntimeException('The Stage blog layout is not available.');
        $intro=DB::run($this->db,"SELECT c.text FROM content c JOIN pages p ON p.id=c.page WHERE p.slug='my-videos' AND c.archived=0 AND c.showonweb='Yes' AND c.text<>'' ORDER BY c.sort,c.id LIMIT 1")->fetchColumn() ?: '';
        $report=[];$draft=bin2hex(random_bytes(24));$owner=CmsImages::owner();
        foreach($sources as $source){
            $previous=DB::run($this->db,'SELECT * FROM cms_video_blog_import WHERE feed_id=?',[$source['id']])->fetch();
            if($previous){
                if(!DB::run($this->db,'SELECT id FROM blog WHERE id=?',[$previous['blog_id']])->fetchColumn())throw new RuntimeException('A previously imported blog is missing.');
                $report[]=['feed_id'=>(int)$source['id'],'blog_id'=>(int)$previous['blog_id'],'outcome'=>'already imported'];continue;
            }
            $date=DateTimeImmutable::createFromFormat('!Y-m-d',$source['date']);
            if(!$date || $date->format('Y-m-d')!==$source['date'] || $source['date']<'1000-01-01')throw new RuntimeException('Video '.$source['id'].' has no valid original date.');
            $galleries=DB::run($this->db,"SELECT * FROM gallery WHERE record_id=? AND form_name='feeds' AND archived=0",[$source['id']])->fetchAll();
            if($galleries)throw new RuntimeException('Video '.$source['id'].' has gallery images which need explicit migration.');
            $notes=[];$code=self::vimeoCode($source);$existing=null;
            if($code){
                preg_match('/^[0-9]+/',$code,$idMatch);
                foreach(DB::run($this->db,"SELECT id,date,video FROM blog WHERE archived=0 AND video IS NOT NULL AND video<>''")->fetchAll() as $candidate){
                    if(preg_match('/^[0-9]+/',$candidate['video'],$candidateMatch) && $candidateMatch[0]===$idMatch[0]){$existing=$candidate;break;}
                }
            }
            if($existing){$blogId=(int)$existing['id'];$outcome='existing blog';$notes[]='Video already present in this blog; its content and date were left unchanged.';}
            else{
                $published=$code?$source['showonweb']:'No';
                $text=$intro;
                if(!$code){$notes[]='Unsupported legacy provider '.$source['mediasource'].'; original reference '.$source['mediaref'].' preserved in source snapshot. Needs a replacement Vimeo address.';$text.='<p><strong>Draft: this video needs an updated link before publishing.</strong> Original video provider: '.blogEscape($source['mediasource']).'; reference: '.blogEscape($source['mediaref']).'.</p>';}
                $input=['title'=>trim($source['title']),'name'=>mb_substr(trim($source['name']),0,64),'slug'=>'','date'=>$source['date'],'layout'=>$layout,'text'=>$text,'text1'=>'','shorttext'=>'','video'=>$code ?? '','showonweb'=>$published];
                $blogId=saveBlog($this->db,0,$input,'');$outcome=$code?'created':'draft needs video';
                $path=self::artworkPath($source['image']);
                if($path){
                    $asset=$this->images->createAsset($path,$source['image'],'blog',$draft,$owner);
                    $snapshot=$this->images->snapshot($blogId);
                    $manifest=[['id'=>'u:'.$asset['id'],'alt'=>trim($source['title']),'caption'=>'','published'=>true,'cover'=>true,'coverOnly'=>false]];
                    $this->images->apply($blogId,$blogId,$manifest,$snapshot['revision'],$draft,$owner);
                }else{$notes[]=$source['image']===''?'No artwork was attached to the original video.':'Original artwork file is missing: '.$source['image'];}
            }
            DB::run($this->db,'INSERT INTO cms_video_blog_import(feed_id,blog_id,outcome,source_json,notes_json) VALUES (?,?,?,?,?)',[$source['id'],$blogId,$outcome,json_encode(['feed'=>$source,'introduction'=>$intro,'gallery'=>$galleries],JSON_THROW_ON_ERROR),json_encode($notes,JSON_THROW_ON_ERROR)]);
            $report[]=['feed_id'=>(int)$source['id'],'blog_id'=>$blogId,'title'=>$source['title'],'date'=>$source['date'],'outcome'=>$outcome,'notes'=>$notes];
        }
        return $report;
    }
    public function retainFiles(): void {$this->images->retainFiles();}
    public function discardFiles(): void {$this->images->discardFiles();}
}
