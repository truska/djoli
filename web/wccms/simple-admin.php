<?php
ob_start(); $pageType=''; $simpleDashboard=true;
require 'setting/main-top-files.php';
$tab=($_GET['tab'] ?? '')==='menu'?'permissions':'users';
function adminEscape($value): string {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
$_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['admin_csrf'],$_POST['csrf'])) throw new RuntimeException('Refresh this page and try again.');
        if (!CmsAccess::allowed($conn,$user,$tab)) throw new RuntimeException('You do not have permission to manage this function.');
        $conn->beginTransaction();
        if ($tab==='permissions') {
            foreach (['User','Admin'] as $role) foreach(CmsAccess::features() as $key=>$label) {
                if($role==='User' && in_array($key,['users','permissions','ai_prompts_manage'],true)) continue;
                DB::run($conn,'INSERT INTO cms_dashboard_access(role_name,feature,allowed) VALUES(?,?,?) ON DUPLICATE KEY UPDATE allowed=VALUES(allowed)',[$role,$key,isset($_POST['access'][$role][$key])?1:0]);
            }
        } else {
            $id=max(0,(int)($_POST['id'] ?? 0));
            $old=$id?DB::run($conn,'SELECT * FROM cms_adminlogin WHERE id=? FOR UPDATE',[$id])->fetch():null;
            if($id && !$old) throw new RuntimeException('User not found.');
            if($old && $old['userrole']==='Tech' && !CmsAccess::isTech($user)) throw new RuntimeException('Only Tech can edit a Tech account.');
            $email=trim((string)($_POST['username'] ?? ''));
            $first=trim((string)($_POST['firstname'] ?? '')); $last=trim((string)($_POST['surname'] ?? ''));
            $role=(string)($_POST['userrole'] ?? 'User'); $archived=isset($_POST['archived'])?1:0;
            if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>64 || mb_strlen($first)>32 || mb_strlen($last)>32) throw new RuntimeException('Enter a valid email and names of up to 32 characters.');
            if(!in_array($role,CmsAccess::isTech($user)?['User','Admin','Tech']:['User','Admin'],true)) throw new RuntimeException('Choose an allowed role.');
            if($id===(int)$user['id'] && ($archived || $role!==$user['userrole'] || $email!==$user['username'])) throw new RuntimeException('You cannot disable your own account or change its role or sign-in email.');
            if(DB::run($conn,'SELECT id FROM cms_adminlogin WHERE username=? AND id<>?',[$email,$id])->fetch()) throw new RuntimeException('That email is already in use.');
            if($id) DB::run($conn,'UPDATE cms_adminlogin SET username=?,firstname=?,surname=?,userrole=?,archived=? WHERE id=?',[$email,$first,$last,$role,$archived,$id]);
            else DB::run($conn,"INSERT INTO cms_adminlogin(username,password,firstname,surname,userrole,archived,pass_key,image) VALUES(?,?,?,?,?,?,?,'')",[$email,md5(bin2hex(random_bytes(32))),$first,$last,$role,$archived,'']);
        }
        $conn->commit(); $_SESSION['admin_notice']='Changes saved.';
        header('Location: simple-admin.php?tab='.($tab==='permissions'?'menu':'users'),true,303); exit;
    } catch(Throwable $e) {
        if($conn->inTransaction())$conn->rollBack();
        $error=$e instanceof RuntimeException && !$e instanceof PDOException?$e->getMessage():'Changes could not be saved. Please try again.';
    }
}
$notice=$_SESSION['admin_notice'] ?? ''; unset($_SESSION['admin_notice']);
$edit=null;
if($tab==='users' && CmsAccess::allowed($conn,$user,'users') && !empty($_GET['edit'])) $edit=DB::run($conn,'SELECT id,username,firstname,surname,userrole,archived FROM cms_adminlogin WHERE id=?',[(int)$_GET['edit']])->fetch();
?>
<!DOCTYPE html><html lang="en"><head><?php include 'include/header-code.php';?><link rel="stylesheet" href="css/simple-pages.css"><link rel="stylesheet" href="css/site-settings.css"></head><body>
<script>if(matchMedia('(min-width:769px)').matches)document.body.classList.add('is-sidebar-nav-open');</script>
<section id="container"><?php include 'include/header.php'; include 'include/sidebar.php';?><section id="main-content"><section class="wrapper simple-pages site-settings">
<div class="settings-heading"><h1>Admin</h1><a class="simple-button" href="dashboard.php">Dashboard</a></div>
<nav class="settings-tabs" aria-label="Admin functions">
<?php if(CmsAccess::allowed($conn,$user,'users')):?><a class="simple-button" href="simple-admin.php?tab=users">Users</a><?php endif;?>
<?php if(CmsAccess::allowed($conn,$user,'permissions')):?><a class="simple-button" href="simple-admin.php?tab=menu">Menu</a><?php endif;?></nav>
<?php if($notice):?><p role="status"><?=adminEscape($notice)?></p><?php endif;?>
<?php if($error):?><p role="alert"><?=adminEscape($error)?></p><?php endif;?>
<?php if(!CmsAccess::allowed($conn,$user,$tab)): http_response_code(403);?><p>You do not have permission to manage this function.</p>
<?php elseif($tab==='permissions'):?>
<h2>Menu access rights</h2><p>Choose which dashboard and Admin functions each role can open. Existing feature permissions still apply. Admin is restricted to Admin and Tech. Tech retains access to all functions.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=adminEscape($_SESSION['admin_csrf'])?>">
<table class="table"><thead><tr><th scope="col">Function</th><th scope="col">User</th><th scope="col">Admin</th></tr></thead><tbody>
<?php foreach(CmsAccess::features() as $key=>$label):?><tr><th scope="row"><?=adminEscape($label)?></th><?php foreach(['User','Admin'] as $role):?><td><?php if($role==='User' && in_array($key,['users','permissions','ai_prompts_manage'],true)):?>Unavailable<?php else:?><input type="checkbox" name="access[<?=$role?>][<?=$key?>]" aria-label="<?=adminEscape($role.': '.$label)?>" <?=CmsAccess::allowed($conn,['userrole'=>$role,'archived'=>0],$key)?'checked':''?>><?php endif;?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table><button class="simple-button primary">Save access rights</button></form>
<?php else:?>
<h2>Users</h2><p>Create users, edit their details and role, or disable their access. New users can use the existing email sign-in or password reset on the login screen.</p>
<table class="table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach(DB::run($conn,'SELECT id,firstname,surname,username,userrole,archived FROM cms_adminlogin ORDER BY firstname,surname,id')->fetchAll() as $account):?><tr><td><?=adminEscape($account['firstname'].' '.$account['surname'])?></td><td><?=adminEscape($account['username'])?></td><td><?=adminEscape($account['userrole'])?></td><td><?=$account['archived']?'Disabled':'Active'?></td><td><?php if($account['userrole']!=='Tech'||CmsAccess::isTech($user)):?><a href="simple-admin.php?edit=<?=(int)$account['id']?>#user-editor">Edit</a><?php endif;?></td></tr><?php endforeach;?></tbody></table>
<h2 id="user-editor"><?=$edit?'Edit user':'New user'?></h2>
<form method="post" class="settings-form"><input type="hidden" name="csrf" value="<?=adminEscape($_SESSION['admin_csrf'])?>"><input type="hidden" name="id" value="<?=(int)($edit['id'] ?? 0)?>">
<div class="settings-grid"><label>First name<input name="firstname" maxlength="32" value="<?=adminEscape($edit['firstname'] ?? '')?>"></label><label>Surname<input name="surname" maxlength="32" value="<?=adminEscape($edit['surname'] ?? '')?>"></label><label>Email<input type="email" name="username" required maxlength="64" value="<?=adminEscape($edit['username'] ?? '')?>"></label><label>Role<select name="userrole"><?php foreach(CmsAccess::isTech($user)?['User','Admin','Tech']:['User','Admin'] as $role):?><option <?=($edit['userrole'] ?? 'User')===$role?'selected':''?>><?=$role?></option><?php endforeach;?></select></label><label><input type="checkbox" name="archived" <?=!empty($edit['archived'])?'checked':''?>> Disabled</label></div>
<button class="simple-button primary">Save user</button> <a class="simple-button" href="simple-admin.php">New user</a></form>
<?php endif;?></section></section><?php include 'include/footer-code.php';?></section></body></html>
