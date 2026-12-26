<?php
require_once __DIR__.'/simpleSection.php';
require_once __DIR__.'/../../../private/BlogLayouts.php';
function blogCan(PDO $db,int $level,string $operation='edit'): bool
{
    $url=$operation==='add'?'recordAddv4.php':'recordViewv4.php';
    return (bool)DB::run($db,"SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=21 AND m.url=? AND m.showonweb='Yes' AND r.level<=? LIMIT 1",[$url,$level])->fetch();
}
function blogEscape($value): string {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function blankBlog(): array
{
    return ['type'=>1,'name'=>'','title'=>'','slug'=>'','date'=>date('Y-m-d'),'layout'=>(int)DB::query("SELECT id FROM layout WHERE url='content-blog-stage.php' AND blog_detail=1 AND showonweb='Yes' AND archived=0 ORDER BY id LIMIT 1")->fetchColumn(),'text'=>'','text1'=>'','shorttext'=>'','image'=>'','imagebanner'=>null,'video'=>null,'embed'=>'','home-head'=>'','category'=>'','course'=>null,'keyword'=>'','showonweb'=>'No','archived'=>0];
}
function blogSlug(string $title): string
{
    $ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$title);
    return substr(trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/','-',$ascii===false?$title:$ascii)),'-'),0,64) ?: 'blog';
}
function blogValues(PDO $db,array $input,array $source,bool $copy=false): array
{
    $values=[];
    foreach(['title','name','slug','date','text','text1','shorttext','video','showonweb'] as $field){
        if(!is_string($input[$field] ?? null))throw new RuntimeException('Some blog fields were not received. Your changes have not been saved.');
        $values[$field]=$input[$field];
    }
    $layout=filter_var($input['layout'] ?? ($source['layout'] ?? 0),FILTER_VALIDATE_INT);
    if($layout===false || $layout<0)throw new RuntimeException('Please choose a valid blog layout.');
    if($layout>0 && $layout!==(int)($source['layout'] ?? 0) && !cmsBlogDetailLayoutFile($db,$layout))throw new RuntimeException('That layout is not available for blogs.');
    $values['layout']=$layout;
    $values['title']=trim($values['title']);$values['name']=trim($values['name']);$values['slug']=trim($values['slug']);
    if($values['title']==='')throw new RuntimeException('Please enter a blog title.');
    if($values['name']==='')$values['name']=$values['title'];
    foreach(['title'=>'Title','name'=>'Internal name','slug'=>'Blog address'] as $field=>$label)if(mb_strlen($values[$field],'UTF-8')>64)throw new RuntimeException($label.' must be 64 characters or fewer.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$values['date']);
    if(!$date || $date->format('Y-m-d')!==$values['date'] || $values['date']<'1000-01-01')throw new RuntimeException('Please enter a valid blog date.');
    if(!in_array($values['showonweb'],['Yes','No'],true))throw new RuntimeException('Choose Published or Not published.');
    if($copy)$values['showonweb']='No';
    $values['video']=simpleVimeoCode($values['video']);
    if(strlen($values['video'])>32)throw new RuntimeException('This Vimeo video code is too long for the existing blog field.');
    if($copy && $values['slug']===($source['slug'] ?? ''))$values['slug']='';
    $automatic=$values['slug']==='';
    if($automatic)$values['slug']=blogSlug($values['title']);
    if(!preg_match('/^[a-zA-Z0-9_-]+$/D',$values['slug']))throw new RuntimeException('The blog address can contain letters, numbers, hyphens and underscores.');
    $exclude=$copy?0:(int)($source['id'] ?? 0);$base=$values['slug'];$suffix=1;
    $checkSlug=$automatic || $copy || $values['slug']!==($source['slug'] ?? null);
    while($checkSlug && DB::run($db,'SELECT id FROM blog WHERE slug=? AND id<>? LIMIT 1',[$values['slug'],$exclude])->fetch()){
        if(!$automatic)throw new RuntimeException('That blog address is already used. Choose another or leave it blank to generate one.');
        $ending='-'.(++$suffix);$values['slug']=substr($base,0,64-strlen($ending)).$ending;
    }
    return $values;
}
function saveBlog(PDO $db,int $id,array $input,string $revision,bool $copy=false): int
{
    if ($copy) throw new RuntimeException('Copying blogs is no longer available.');
    $source=$id?DB::run($db,'SELECT * FROM blog WHERE id=? AND archived=0 FOR UPDATE',[$id])->fetch():blankBlog();
    if(!$source)throw new RuntimeException('This blog is no longer available.');
    if($id && !hash_equals(hash('sha256',json_encode($source)),$revision))throw new RuntimeException('Someone has changed this blog since you opened it. Your text is still shown below. Reopen the blog in another tab to compare before continuing.');
    $values=blogValues($db,$input,$source,$copy);
    if($id && !$copy){
        $assignments=array_map(static fn($field)=>'`'.$field.'`=?',array_keys($values));
        DB::run($db,'UPDATE blog SET '.implode(',',$assignments).' WHERE id=?',array_merge(array_values($values),[$id]));return $id;
    }
    $record=array_replace($source,$values);unset($record['id'],$record['created'],$record['modified']);
    $columns=array_map(static fn($field)=>'`'.$field.'`',array_keys($record));
    DB::run($db,'INSERT INTO blog ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($record),'?')).')',array_values($record));
    return (int)$db->lastInsertId();
}
function publishBlog(PDO $db,int $id,string $published): void
{
    if(!in_array($published,['Yes','No'],true))throw new RuntimeException('Choose Published or Not published.');
    if(!DB::run($db,'SELECT id FROM blog WHERE id=? AND archived=0 FOR UPDATE',[$id])->fetch())throw new RuntimeException('This blog is no longer available.');
    DB::run($db,'UPDATE blog SET showonweb=? WHERE id=?',[$published,$id]);
}
