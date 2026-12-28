<?php
function superAnnouncementValues(array $input, bool $allowEmptyText = false): array
{
    $values = [];
    foreach (['text','bgcolor','textcolor','showfrom','showto','status','showonweb','sort'] as $key) {
        if (!isset($input[$key]) || !is_string($input[$key])) { throw new RuntimeException('Please complete all fields.'); }
        $values[$key] = $input[$key] ?? '';
    }
    if (!$allowEmptyText && trim(strip_tags($values['text'])) === '') { throw new RuntimeException('Please enter announcement text.'); }
    foreach (['bgcolor','textcolor'] as $key) {
        if (!preg_match('/^#[0-9a-f]{6}$/iD', $values[$key])) { throw new RuntimeException('Please choose valid colours.'); }
    }
    foreach (['showfrom','showto'] as $key) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values[$key]);
        if (!$date || $date->format('Y-m-d') !== $values[$key]) { throw new RuntimeException('Please choose valid start and end dates.'); }
    }
    if ($values['showto'] < $values['showfrom']) { throw new RuntimeException('The end date must be on or after the start date.'); }
    if (!in_array($values['status'], ['show','hide'], true) || !in_array($values['showonweb'], ['Yes','No'], true)) { throw new RuntimeException('Please choose valid visibility settings.'); }
    $sort = filter_var($values['sort'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>2147483647]]);
    if ($sort === false) { throw new RuntimeException('Sort order must be a whole number from 0 to 2147483647.'); }
    $values['sort'] = $sort;
    return $values;
}
function saveSuperAnnouncement(PDO $conn, int $id, array $input, string $revision): int
{
    return saveAnnouncement($conn, $id, $input, $revision, 'super');
}
function saveAnnouncement(PDO $conn, int $id, array $input, string $revision, string $type): int
{
    if (!in_array($type, ['announcement','super'], true)) { throw new RuntimeException('Please choose an announcement type.'); }
    if ($type === 'super') { $input['status'] = 'show'; }
    $values = superAnnouncementValues($input, $type === 'super' && is_string($input['heading'] ?? null) && trim($input['heading']) !== '');
    {
        foreach (['heading'=>128, 'shortheading'=>32] as $key=>$limit) {
            if (!is_string($input[$key] ?? '') || mb_strlen($input[$key] ?? '') > $limit) { throw new RuntimeException('Please enter valid headings.'); }
            $values[$key] = $input[$key] ?? '';
        }
        if ($type === 'announcement' && trim($values['heading']) === '') { throw new RuntimeException('Please enter a heading.'); }
    }
    if ($id) {
        $record = DB::run($conn, "SELECT * FROM announcement WHERE id=? AND announcement_type=? AND archived=0 FOR UPDATE", [$id,$type])->fetch();
        if (!$record || !hash_equals(hash('sha256', json_encode($record)), $revision)) { throw new RuntimeException('This announcement has changed. Copy your text and reopen it before saving.'); }
        $sets = array_map(static fn($key) => '`'.$key.'`=?', array_keys($values));
        DB::run($conn, 'UPDATE announcement SET '.implode(',', $sets).' WHERE id=?', [...array_values($values),$id]);
        return $id;
    }
    $values = array_merge(['announcement_type'=>$type,'heading'=>'','shortheading'=>''], $values);
    DB::run($conn, 'INSERT INTO announcement (`'.implode('`,`',array_keys($values)).'`) VALUES ('.implode(',',array_fill(0,count($values),'?')).')', array_values($values));
    return (int)$conn->lastInsertId();
}

function announcementList(PDO $conn, string $type, int $page=1, int $pageSize=24): array
{
    if (!in_array($type,['announcement','super'],true)) throw new RuntimeException('Please choose an announcement type.');
        $pageSize=max(1,min(100,$pageSize));
    $offset=(max(1,$page)-1)*$pageSize;
    return DB::run($conn,'SELECT * FROM announcement WHERE announcement_type=? AND archived=0 ORDER BY showfrom DESC,sort ASC,id DESC LIMIT '.$pageSize.' OFFSET '.$offset,[$type])->fetchAll();
}
/** Publication is independent of the normal bar's initial expanded/collapsed state. */
function publishAnnouncement(PDO $conn, int $id, string $published, string $type): void
{
    if (!in_array($type,['announcement','super'],true) || !in_array($published,['Yes','No'],true)) throw new RuntimeException('Please choose a valid announcement and publication status.');
    $record=DB::run($conn,'SELECT id FROM announcement WHERE id=? AND announcement_type=? AND archived=0 FOR UPDATE',[$id,$type])->fetch();
    if (!$record) throw new RuntimeException('This announcement is no longer available in this tab.');
    DB::run($conn,'UPDATE announcement SET showonweb=? WHERE id=? AND announcement_type=? AND archived=0',[$published,$id,$type]);
}

function announcementListState(PDO $conn, string $type, int $page, int $pageSize=24): array
{
    if (!in_array($type,['announcement','super'],true)) throw new RuntimeException('Please choose an announcement type.');
    $pageSize=max(1,min(100,$pageSize));
    $total=(int)DB::run($conn,'SELECT COUNT(*) FROM announcement WHERE announcement_type=? AND archived=0',[$type])->fetchColumn();
    $pages=max(1,(int)ceil($total/$pageSize));
    $page=max(1,min($page,$pages));
    return ['total'=>$total,'page'=>$page,'pages'=>$pages,'items'=>announcementList($conn,$type,$page,$pageSize)];
}
