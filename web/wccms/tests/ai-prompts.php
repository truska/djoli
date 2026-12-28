<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../../../private/db.php';
require_once __DIR__.'/../../../private/CmsAccess.php';
require_once __DIR__.'/../controllers/aiPrompts.php';
$db=DB::connection();
function promptCheck(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$db->beginTransaction();
try {
    // Configure both roles as enabled to prove User cannot bypass the role restriction.
    foreach (['Admin','User'] as $role) foreach (['ai_prompts','ai_prompts_manage'] as $feature) {
        DB::run($db,'INSERT INTO cms_dashboard_access(role_name,feature,allowed) VALUES(?,?,1) ON DUPLICATE KEY UPDATE allowed=1',[$role,$feature]);
    }
    $admin=['userrole'=>'Admin','archived'=>0]; $user=['userrole'=>'User','archived'=>0];
    $marker='__ai_prompt_test_'.bin2hex(random_bytes(6));
    $text="Create a banner, 1600px × 600px.\n\nKeep <image> & \"quoted text\" literally.\n100% plain_text!";
    $id=saveAiPrompt($db,$admin,['id'=>0,'title'=>$marker,'text'=>$text]);
    $record=DB::run($db,'SELECT * FROM cms_ai_prompts WHERE id=?',[$id])->fetch();
    promptCheck($record['text']===$text,'Plain text or line breaks changed.');
    promptCheck(listAiPrompts($db,$marker)['total']===1,'Title search failed.');
    promptCheck(in_array($id,array_map('intval',array_column(listAiPrompts($db,'100% plain_text!')['rows'],'id')),true),'Literal text search failed.');
    promptCheck(!str_contains(aiPromptEscape($text),'<image>'),'HTML output was not escaped.');
    promptCheck(!CmsAccess::requiresTech('/wccms/simple-ai-prompts.php'),'Prompt page incorrectly requires Tech.');
    promptCheck(CmsAccess::allowed($db,$user,'ai_prompts'),'User cannot view the library.');
    foreach ([['id'=>0,'title'=>'blocked','text'=>'blocked'],['id'=>$id,'title'=>'blocked','text'=>'blocked','revision'=>aiPromptRevision($record)]] as $input) {
        $blocked=false; try { saveAiPrompt($db,$user,$input); } catch (RuntimeException $e) { $blocked=true; }
        promptCheck($blocked,'User was able to write a prompt.');
    }
    $revision=aiPromptRevision($record);
    saveAiPrompt($db,$admin,['id'=>$id,'title'=>$marker,'text'=>$text."\nUpdated",'revision'=>$revision]);
    $blocked=false; try { saveAiPrompt($db,$admin,['id'=>$id,'title'=>$marker,'text'=>'stale','revision'=>$revision]); } catch (RuntimeException $e) { $blocked=true; }
    promptCheck($blocked,'Stale edit overwrote newer text.');
    foreach ([['id'=>0,'title'=>'','text'=>'text'],['id'=>0,'title'=>'Title','text'=>'  '],['id'=>0,'title'=>str_repeat('x',201),'text'=>'text']] as $invalid) {
        $blocked=false; try { saveAiPrompt($db,$admin,$invalid); } catch (RuntimeException $e) { $blocked=true; }
        promptCheck($blocked,'Invalid input was accepted.');
    }
    DB::run($db,"UPDATE cms_dashboard_access SET allowed=0 WHERE role_name='Admin' AND feature='ai_prompts_manage'");
    $blocked=false; try { saveAiPrompt($db,$admin,['id'=>0,'title'=>'denied','text'=>'text']); } catch (RuntimeException $e) { $blocked=true; }
    promptCheck($blocked,'Disabled management permission was bypassed.');
    promptCheck(!CmsAccess::allowed($db,['userrole'=>'Admin','archived'=>1],'ai_prompts'),'Disabled account can view prompts.');
    echo "PASS: admin create/edit, exact plain text, title/text search, HTML escaping, User write denial, stale edit protection, validation and permission denial. Fixtures rolled back.\n";
} finally { $db->rollBack(); }
