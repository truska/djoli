<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';
require __DIR__.'/../../../private/CmsAccess.php';
require __DIR__.'/../controllers/simpleArchive.php';
function settingsAccessCheck(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$db=DB::connection();$db->beginTransaction();
try {
    foreach(['User','Admin','Tech'] as $role) {
        $account=['userrole'=>$role,'archived'=>0];
        $legacy=(bool)DB::run($db,"SELECT m.id FROM `cms_admin-menu` m JOIN cms_userrole r ON r.name=m.userrole JOIN cms_userrole a ON a.name=? WHERE m.form=2 AND m.url='recordPreferences.php' AND m.showonweb='Yes' AND r.level<=a.level LIMIT 1",[$role])->fetchColumn();
        foreach(['menu','design','settings'] as $feature) {
            DB::run($db,'DELETE FROM cms_dashboard_access WHERE role_name=? AND feature=?',[$role,$feature]);
            settingsAccessCheck(CmsAccess::allowed($db,$account,$feature)===($role==='Tech'||$legacy),'Missing rule changed legacy access');
            foreach([0,1] as $allow) {
                DB::run($db,'INSERT INTO cms_dashboard_access(role_name,feature,allowed) VALUES(?,?,?) ON DUPLICATE KEY UPDATE allowed=VALUES(allowed)',[$role,$feature,$allow]);
                settingsAccessCheck(CmsAccess::allowed($db,$account,$feature)===($role==='Tech'||(bool)$allow),"Explicit rule ignored: $role $feature $allow");
                settingsAccessCheck(CmsAccess::allowed($db,$account,'admin')===($role!=='User'),'Admin role boundary changed');
                settingsAccessCheck(!CmsAccess::allowed($db,['userrole'=>$role,'archived'=>1],$feature),'Disabled account gained access');
                if($feature==='menu')settingsAccessCheck(cmsArchiveCan($db,['level'=>-1],'menu',$account)===CmsAccess::allowed($db,$account,'menu'),'Menu archive differs from Menu access');
            }
        }
    }
    foreach(['menu','design','settings'] as $selected) {
        foreach(['menu','design','settings'] as $feature)DB::run($db,"INSERT INTO cms_dashboard_access(role_name,feature,allowed) VALUES('User',?,?) ON DUPLICATE KEY UPDATE allowed=VALUES(allowed)",[$feature,(int)($selected===$feature)]);
        foreach(['menu','design','settings'] as $feature)settingsAccessCheck(CmsAccess::allowed($db,['userrole'=>'User'],$feature)===($selected===$feature),'Feature grant leaked to another tool');
    }
    settingsAccessCheck(!cmsArchiveCan($db,[],'menu'),'Archive accepted missing account');
    echo "PASS: independent feature grants/denials, legacy fallback, disabled accounts, Admin boundary, Tech recovery, and Menu archive policy. Changes rolled back.\n";
} finally {$db->rollBack();}
