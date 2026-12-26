<?php
require_once __DIR__.'/../../../private/LayoutRegistry.php';
function simpleSectionFields(array $section): array
{
    $layout = cmsSectionLayout(DB::connection(), (int)($section['layout'] ?? 0));
    if (!empty($layout['image_only'])) return ['title'];
    $fields = ['title', 'heading', 'showheading', 'subheading', 'text', 'text1', 'video'];
    foreach (['subheading1', 'text2', 'text3'] as $field) {
        if (trim((string)($section[$field] ?? '')) !== '') { $fields[] = $field; }
    }
    return $fields;
}
function simpleVimeoCode(string $value): string
{
    $value = trim($value);
    if ($value === '') { return ''; }
    if (strlen($value) > 2048) { throw new RuntimeException('The Vimeo video address is too long.'); }
    if (preg_match('/^([0-9]+)(?:\?h=([a-zA-Z0-9]+))?$/D', $value) && strlen($value) <= 128) { return $value; }
    $url = parse_url($value);
    if (!$url || !in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)
        || !in_array(strtolower($url['host'] ?? ''), ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
        throw new RuntimeException('Paste the Vimeo video address, for example https://vimeo.com/123456789.');
    }
    $path = trim($url['path'] ?? '', '/');
    if (!preg_match('~^(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?([0-9]+)(?:/([a-zA-Z0-9]+))?$~D', $path, $match)) {
        throw new RuntimeException('This Vimeo address does not identify a video. Please copy the video address again.');
    }
    parse_str($url['query'] ?? '', $query);
    $hash = $match[2] ?? ($query['h'] ?? '');
    if (!is_string($hash) || ($hash !== '' && !preg_match('/^[a-zA-Z0-9]+$/D', $hash))) {
        throw new RuntimeException('The Vimeo video address is not valid.');
    }
    $result = $match[1] . ($hash !== '' ? '?h=' . $hash : '');
    if (strlen($result) > 128) { throw new RuntimeException('The Vimeo video address is too long.'); }
    return $result;
}
function simpleSectionValues(PDO $connection, array $section, array $input): array
{
    $limits = ['title'=>[32,'Section name'], 'heading'=>[50,'Heading'], 'subheading'=>[64,'Subheading'], 'subheading1'=>[256,'Second subheading']];
    $values = [];
    foreach (simpleSectionFields($section) as $field) {
        if (!isset($input[$field]) || !is_string($input[$field])) { throw new RuntimeException('Some fields were not received. Your changes have not been saved.'); }
        $value = $input[$field];
        if (isset($limits[$field]) && mb_strlen($value, 'UTF-8') > $limits[$field][0]) {
            throw new RuntimeException($limits[$field][1] . ' must be ' . $limits[$field][0] . ' characters or fewer.');
        }
        if ($field === 'showheading' && !in_array($value, ['Yes', 'No'], true)) { throw new RuntimeException('Choose whether to show the heading.'); }
        $values[$field] = $field === 'video' ? simpleVimeoCode($value) : $value;
    }
    foreach (['page','layout','sort'] as $field) {
        $value = filter_var($input[$field] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < ($field==='sort' ? 0 : 1) || $value > 2147483647) {
            throw new RuntimeException('Please choose a valid page, layout and sort order.');
        }
        $values[$field] = $value;
    }
    foreach (['padding-top'=>'Padding top','padding-bottom'=>'Padding bottom'] as $field=>$label) {
        $raw = $input[$field] ?? ($section[$field] ?? 0);
        $padding = filter_var($raw,FILTER_VALIDATE_INT);
        if ($padding===false || $padding<0 || $padding>1000) throw new RuntimeException($label.' must be a whole number from 0 to 1000 pixels.');
        $values[$field] = $padding;
    }
    $page = DB::run($connection, 'SELECT id FROM pages WHERE id=? AND archived=0 AND (showincms=1 OR id=?)', [$values['page'], $section['page']])->fetch();
    if (!$page) { throw new RuntimeException('The selected page is not available in this CMS.'); }
    $layout = cmsSectionLayout($connection, $values['layout']);
    $currentType = (string)DB::run($connection,'SELECT type FROM layout WHERE id=?',[$section['layout']])->fetchColumn();
    $group = $input['layout_group'] ?? cmsLayoutGroup($currentType);
    if (!is_string($group) || !$layout || $layout['group'] !== $group) {
        throw new RuntimeException('Choose a layout suitable for this section type.');
    }
    return $values;
}
function currentSimpleSection(PDO $connection, int $pageId, int $sectionId, string $revision): array
{
    $section = DB::run($connection, 'SELECT * FROM content WHERE id=? AND page=? AND archived=0 FOR UPDATE', [$sectionId, $pageId])->fetch();
    if (!$section) { throw new RuntimeException('This section is no longer available on this page.'); }
    if (!hash_equals(hash('sha256', json_encode($section)), $revision)) {
        throw new RuntimeException('Someone has changed this section since you opened it. Your text is still shown below. Open this section in another tab to compare the latest version before continuing.');
    }
    return $section;
}
/** Save only fields exposed by the editor; caller owns the transaction. */
function saveSimpleSection(PDO $connection, int $pageId, int $sectionId, array $input, string $revision): int
{
    $section = currentSimpleSection($connection, $pageId, $sectionId, $revision);
    $values = simpleSectionValues($connection, $section, $input);
    $updates = array_map(static fn($field) => '`'.$field.'`=?', array_keys($values));
    DB::run($connection, 'UPDATE content SET ' . implode(', ', $updates) . ' WHERE id=? AND page=? AND archived=0', array_merge(array_values($values), [$sectionId, $pageId]));
    return $values['page'];
}
function insertSimpleSection(PDO $connection, array $record): int
{
    unset($record['id'], $record['created'], $record['modified']);
    $columns = array_map(static fn($field) => '`'.$field.'`', array_keys($record));
    DB::run($connection, 'INSERT INTO content (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($record), '?')) . ')', array_values($record));
    return (int)$connection->lastInsertId();
}
function copySimpleSection(PDO $connection, int $pageId, int $sectionId, array $input, string $revision): array
{
    $section = currentSimpleSection($connection, $pageId, $sectionId, $revision);
    $values = simpleSectionValues($connection, $section, $input);
    $copy = array_replace($section, $values, ['showonweb'=>'No', 'archived'=>0]);
    // Migrated records can contain the old empty ENUM sentinel, rejected by strict SQL on insert.
    if (!in_array($copy['mediatype'], ['video','musicmix','other'], true)) { $copy['mediatype'] = null; }
    foreach (['halignment'=>['left','center','right'], 'bgcolor'=>['light','dark','medium','white'], 'left_width'=>['60%','50%','70%','80%','100%'], 'contentedit'=>['Yes','No']] as $field=>$options) {
        if (!in_array($copy[$field], $options, true)) { $copy[$field] = $options[0]; }
    }
    $newId = insertSimpleSection($connection, $copy);
    // Keep gallery associations independent while reusing the existing image files.
    $gallery = DB::run($connection, "SELECT * FROM gallery WHERE record_id=? AND form_name='content' AND archived=0", [$sectionId])->fetchAll();
    foreach ($gallery as $image) {
        unset($image['id'], $image['created'], $image['modified']);
        $image['record_id'] = $newId;
        $columns = array_map(static fn($field) => '`'.$field.'`', array_keys($image));
        DB::run($connection, 'INSERT INTO gallery (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0,count($image),'?')) . ')', array_values($image));
    }
    return ['id'=>$newId,'page'=>$values['page']];
}
function blankSimpleSection(int $pageId, int $sort, string $author): array
{
    return ['title'=>'','heading'=>'','showheading'=>'Yes','subheading'=>'','text'=>'','text2'=>null,'text3'=>null,'subheading1'=>'','text1'=>'','page'=>$pageId,'layout'=>(int)DB::query("SELECT id FROM layout WHERE url='content-standard-stage.php' AND showonweb='Yes' AND archived=0 ORDER BY id LIMIT 1")->fetchColumn(),'sort'=>$sort,'image'=>'','video'=>'','padding-top'=>0,'padding-bottom'=>32,'halignment'=>'left','bgcolor'=>'light','qtyrecords'=>4,'acrossgrid'=>3,'left_width'=>'60%','mediatype'=>null,'checkbox'=>'','author'=>mb_substr($author,0,32,'UTF-8'),'contentedit'=>'Yes','showonweb'=>'No','archived'=>0];
}
function createSimpleSection(PDO $connection, array $blank, array $input): array
{
    $values = simpleSectionValues($connection, $blank, $input);
    $id = insertSimpleSection($connection, array_replace($blank, $values));
    return ['id'=>$id,'page'=>$values['page']];
}
