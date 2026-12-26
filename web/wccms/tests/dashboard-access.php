<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';
require __DIR__.'/../../../private/CmsAccess.php';
function checkDashboard(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$db=DB::connection();$db->beginTransaction();
try {
    foreach(['User'=>false,'Admin'=>true,'Tech'=>true] as $role=>$expected) {
        checkDashboard(CmsAccess::allowed($db,['userrole'=>$role,'archived'=>0],'admin')===$expected,'Admin boundary failed: '.$role);
        checkDashboard(!CmsAccess::allowed($db,['userrole'=>$role,'archived'=>1],'admin'),'Disabled account allowed');
    }
    DB::run($db,"INSERT INTO cms_dashboard_access(role_name,feature,allowed) VALUES('User','pages',0) ON DUPLICATE KEY UPDATE allowed=0");
    checkDashboard(!CmsAccess::allowed($db,['userrole'=>'User'],'pages'),'Denied User permission ignored');
    checkDashboard(CmsAccess::allowed($db,['userrole'=>'Tech'],'pages'),'Tech recovery access lost');
    DB::run($db,"UPDATE cms_dashboard_access SET allowed=1 WHERE role_name='User' AND feature='pages'");
    checkDashboard(CmsAccess::allowed($db,['userrole'=>'User'],'pages'),'Allowed User permission ignored');
    DB::run($db,"INSERT INTO cms_dashboard_access(role_name,feature,allowed) VALUES('User','users',1) ON DUPLICATE KEY UPDATE allowed=1");
    checkDashboard(!CmsAccess::allowed($db,['userrole'=>'User'],'users'),'User elevated into Admin');
    echo "PASS: Admin/Tech boundary, disabled accounts, role permissions, and Tech recovery access. Test changes rolled back.\n";
} finally {$db->rollBack();}
