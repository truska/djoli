<?php
/** Request-scoped previews. Add future content types to this explicit registry. */
final class CmsPreview
{
    private const TARGETS = [
        'blog' => ['table'=>'blog', 'feature'=>'blogs', 'form'=>21, 'route'=>'dj-oli-blog', 'editor'=>'simple-blog.php'],
    ];
    private static ?array $context = null;

    public static function active(): bool { return self::$context !== null; }

    public static function canPreview(PDO $db, ?array $account, string $type): bool
    {
        $target = self::TARGETS[$type] ?? null;
        if (!$target || !CmsAccess::allowed($db, $account, $target['feature'])) return false;
        return (bool)DB::run($db, "SELECT m.id FROM `cms_admin-menu` m
            JOIN cms_userrole required_role ON required_role.name=m.userrole
            JOIN cms_userrole account_role ON account_role.name=?
            WHERE m.form=? AND m.url='recordViewv4.php' AND m.showonweb='Yes'
            AND required_role.level<=account_role.level LIMIT 1", [$account['userrole'], $target['form']])->fetchColumn();
    }

    /** Recheck the live account and feature permissions on every preview request. */
    public static function open(PDO $db, ?string $email, string $type, int $id): ?array
    {
        self::$context = null;
        $account = $email ? DB::run($db, 'SELECT userrole,archived FROM cms_adminlogin WHERE username=?', [$email])->fetch() : false;
        if (!self::canPreview($db, $account ?: null, $type)) {
            throw new RuntimeException('Sign in with a CMS account that has permission to edit this content.');
        }
        $target = self::TARGETS[$type];
        $record = $id > 0 ? DB::run($db, 'SELECT * FROM `'.$target['table'].'` WHERE id=? AND archived=0', [$id])->fetch() : false;
        if (!$record) return null;
        self::$context = ['type'=>$type, 'id'=>$id, 'record'=>$record];
        return [
            'route'=>$target['route'].'/'.$id.'/'.rawurlencode($record['slug']),
            'editor'=>'/wccms/'.$target['editor'].'?id='.$id,
        ];
    }

    /** Public reads stay published-only; only the authorised target bypasses that filter. */
    public static function record(PDO $db, string $type, int $id): ?array
    {
        $target = self::TARGETS[$type] ?? null;
        if (!$target) return null;
        if (self::$context && self::$context['type']===$type && self::$context['id']===$id) return self::$context['record'];
        return DB::run($db, 'SELECT * FROM `'.$target['table']."` WHERE id=? AND showonweb='Yes' AND archived=0", [$id])->fetch() ?: null;
    }
}
