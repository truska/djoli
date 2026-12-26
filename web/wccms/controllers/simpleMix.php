<?php
require_once __DIR__.'/../../../private/MediaLinks.php';
function mixCan(PDO $db,int $level,string $operation='edit'): bool
{
    $url=$operation==='add'?'recordAddv4.php':'recordViewv4.php';
    return (bool)DB::run($db,"SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole WHERE m.form=25 AND m.url=? AND m.showonweb='Yes' AND r.level<=? LIMIT 1",[$url,$level])->fetch();
}
function mixEscape($value): string {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function blankMix(): array {return ['name'=>'','title'=>'','mediatype'=>'musicmix','mediasource'=>'mixcloud','mediaref'=>'','image'=>'','date'=>date('Y-m-d'),'showonweb'=>'No','archived'=>0];}
function mixValues(array $input,bool $copy=false): array
{
    $values=[];foreach(['title','name','mediaref','date','showonweb'] as $field){if(!is_string($input[$field] ?? null))throw new RuntimeException('Some mix fields were not received. Your changes have not been saved.');$values[$field]=$input[$field];}
    $values['title']=trim($values['title']);$values['name']=trim($values['name']);
    if($values['title']==='')throw new RuntimeException('Please enter a mix title.');
    if($values['name']==='')$values['name']=$values['title'];
    if(mb_strlen($values['title'],'UTF-8')>64 || mb_strlen($values['name'],'UTF-8')>128)throw new RuntimeException('The title must be 64 characters or fewer, and the internal name 128 or fewer.');
    $url=cmsMixcloudUrl($values['mediaref'],false);
    if(!$url)throw new RuntimeException('Paste the complete address of an individual Mixcloud mix, for example https://www.mixcloud.com/oli-peter/my-mix/.');
    $values['mediaref']=$url;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$values['date']);
    if(!$date || $date->format('Y-m-d')!==$values['date'] || $values['date']<'1000-01-01')throw new RuntimeException('Please enter a valid mix date.');
    if(!in_array($values['showonweb'],['Yes','No'],true))throw new RuntimeException('Choose Published or Not published.');
    if($copy)$values['showonweb']='No';return $values;
}
function saveMix(PDO $db,int $id,array $input,string $revision,bool $copy=false): int
{
    if ($copy) throw new RuntimeException('Copying mixes is no longer available.');
    $source=$id?DB::run($db,"SELECT * FROM feeds WHERE id=? AND mediatype='musicmix' AND archived=0 FOR UPDATE",[$id])->fetch():blankMix();
    if(!$source)throw new RuntimeException('This mix is no longer available.');
    if($source['mediasource']!=='mixcloud')throw new RuntimeException('This mix uses another music service. Please use the traditional Media editor for it.');
    if($id && !hash_equals(hash('sha256',json_encode($source)),$revision))throw new RuntimeException('Someone has changed this mix since you opened it. Your changes are still shown below. Reopen the mix in another tab to compare before continuing.');
    $values=mixValues($input,$copy);
    if($id && !$copy){$columns=array_map(static fn($field)=>'`'.$field.'`=?',array_keys($values));DB::run($db,"UPDATE feeds SET ".implode(',',$columns)." WHERE id=? AND mediatype='musicmix'",array_merge(array_values($values),[$id]));return $id;}
    $record=array_replace($source,$values);unset($record['id'],$record['created'],$record['modified']);
    DB::run($db,'INSERT INTO feeds (`'.implode('`,`',array_keys($record)).'`) VALUES ('.implode(',',array_fill(0,count($record),'?')).')',array_values($record));return (int)$db->lastInsertId();
}
function publishMix(PDO $db,int $id,string $published): void
{
    if(!in_array($published,['Yes','No'],true))throw new RuntimeException('Choose Published or Not published.');
    $mix=DB::run($db,"SELECT * FROM feeds WHERE id=? AND mediatype='musicmix' AND archived=0 FOR UPDATE",[$id])->fetch();
    if(!$mix)throw new RuntimeException('This mix is no longer available.');
    if($published==='Yes' && !cmsFeedUrl($mix))throw new RuntimeException('Check this mix’s Mixcloud address before publishing.');
    DB::run($db,"UPDATE feeds SET showonweb=? WHERE id=? AND mediatype='musicmix'",[$published,$id]);
}
