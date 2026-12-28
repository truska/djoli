<?php
/** Plain-text prompt library shared by the CMS page and its checks. */
function aiPromptEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function aiPromptRevision(array $prompt): string
{
    return hash('sha256', json_encode([$prompt['title'], $prompt['text']], JSON_THROW_ON_ERROR));
}
function saveAiPrompt(PDO $db, array $account, array $input): int
{
    if (!CmsAccess::allowed($db, $account, 'ai_prompts') || !CmsAccess::allowed($db, $account, 'ai_prompts_manage')) {
        throw new RuntimeException('Only authorised admins can add or edit AI prompts.');
    }
    $id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
    $title = is_string($input['title'] ?? null) ? trim($input['title']) : '';
    $text = is_string($input['text'] ?? null) ? str_replace(["\r\n", "\r"], "\n", $input['text']) : '';
    if ($id === false || $title === '' || mb_strlen($title, 'UTF-8') > 200 || trim($text) === '' || mb_strlen($text, 'UTF-8') > 50000) {
        throw new RuntimeException('Enter a title of up to 200 characters and prompt text of up to 50,000 characters.');
    }
    if ($id) {
        $old = DB::run($db, 'SELECT id,title,text FROM cms_ai_prompts WHERE id=? FOR UPDATE', [$id])->fetch();
        if (!$old) throw new RuntimeException('This prompt no longer exists.');
        if (!is_string($input['revision'] ?? null) || !hash_equals(aiPromptRevision($old), $input['revision'])) {
            throw new RuntimeException('Another admin changed this prompt. Your text is still below. Copy it before reloading the latest version.');
        }
        DB::run($db, 'UPDATE cms_ai_prompts SET title=?,text=? WHERE id=?', [$title, $text, $id]);
    } else {
        DB::run($db, 'INSERT INTO cms_ai_prompts(title,text) VALUES(?,?)', [$title, $text]);
        $id = (int)$db->lastInsertId();
    }
    return $id;
}
function listAiPrompts(PDO $db, string $search, int $page = 1): array
{
    $where = ''; $args = [];
    if ($search !== '') {
        $where = " WHERE (title LIKE ? ESCAPE '!' OR text LIKE ? ESCAPE '!')";
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $args = [$term, $term];
    }
    $total = (int)DB::run($db, 'SELECT COUNT(*) FROM cms_ai_prompts'.$where, $args)->fetchColumn();
    $pages = max(1, (int)ceil($total / 20)); $page = max(1, min($page, $pages));
    $rows = DB::run($db, 'SELECT id,title,text FROM cms_ai_prompts'.$where.' ORDER BY title,id LIMIT 20 OFFSET '.(($page-1)*20), $args)->fetchAll();
    return compact('rows', 'total', 'pages', 'page');
}
