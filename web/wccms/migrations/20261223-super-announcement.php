<?php
// CLI only: extend the existing announcement editor and preserve existing records.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../../private/db.php';
$conn = DB::connection();
$columns = DB::query('SHOW COLUMNS FROM announcement')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('announcement_type', $columns, true)) {
    DB::query("ALTER TABLE announcement ADD announcement_type ENUM('announcement','super') NOT NULL DEFAULT 'announcement'");
}
$conn->beginTransaction();
try {
    $form = DB::query("SELECT id FROM cms_form WHERE name='announcement' AND archived=0 LIMIT 1")->fetchColumn();
    if (!$form) { throw new RuntimeException('Announcement CMS form missing.'); }
    $template = DB::query('SELECT * FROM cms_form_field WHERE form=? AND name=? LIMIT 1', [$form,'heading'])->fetch();
    $addField = static function (array $changes) use ($template, $form, $conn): int {
        $existing = DB::query('SELECT id FROM cms_form_field WHERE form=? AND name=?', [$form,$changes['name']])->fetchColumn();
        if ($existing) { return (int)$existing; }
        $row = array_replace($template, ['selected'=>'No'], $changes);
        unset($row['id'],$row['created'],$row['modified']);
        $names = array_keys($row);
        DB::query('INSERT INTO cms_form_field (`'.implode('`,`',$names).'`) VALUES ('.implode(',',array_fill(0,count($names),'?')).')',array_values($row));
        return (int)$conn->lastInsertId();
    };
    $type = $addField(['title'=>'Announcement Type','label'=>'Announcement type','name'=>'announcement_type','field'=>16,'sort'=>10,'value'=>'announcement','placeholder'=>'','comment'=>'Announcement: expandable bar. Super Announcement: homepage popup.']);
    $status = $addField(['title'=>'Status','label'=>'Status','name'=>'status','field'=>16,'sort'=>490,'value'=>'hide','placeholder'=>'','comment'=>'Must be show, within the dates, and Show on web must be Yes.']);
    $addField(['title'=>'Sort order','label'=>'Sort order','name'=>'sort','field'=>1,'sort'=>480,'value'=>'0','placeholder'=>'','comment'=>'Lower numbers appear first when start dates match.']);
    foreach ([$type=>['announcement'=>'Announcement','super'=>'Super Announcement'], $status=>['hide'=>'Hide','show'=>'Show']] as $field=>$options) {
        foreach ($options as $value=>$display) {
            if (!DB::query('SELECT id FROM cms_form_field_options WHERE form_field=? AND value=?',[$field,$value])->fetchColumn()) {
                DB::query("INSERT INTO cms_form_field_options (form_field,value,display,checked,sort) VALUES (?,?,?,'No',?)",[$field,$value,$display,$value==='announcement'||$value==='hide'?0:1]);
            }
        }
    }
    DB::query("UPDATE cms_form_field SET showadd='Yes' WHERE form=? AND name IN ('text','showfrom','showto','bgcolor','textcolor')",[$form]);
    DB::query("UPDATE cms_form_field SET label='Show on web' WHERE form=? AND name='showonweb'",[$form]);
    DB::query("UPDATE cms_form SET title='Announcements', col2='announcement_type', col2name='Type', col2type='Select', viewnotes='Choose Announcement for the expandable bar, or Super Announcement for a homepage popup. Super Announcement uses one text field. Both require status Show, Show on web Yes, and valid dates.' WHERE id=?",[$form]);
    $conn->commit();
    echo "Announcement type flag and CMS controls ready.\n";
} catch (Throwable $error) { $conn->rollBack(); throw $error; }
