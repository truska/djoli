<?php
/** Seven-day, browser-specific CMS login. Only a hash of the random token is stored. */
final class CmsRememberLogin
{
    public const COOKIE = '__Secure-cms_remember';
    public const LIFETIME = 7 * 24 * 60 * 60;

    public static function install(): void
    {
        // Existing installations only need ordinary SELECT/INSERT/DELETE privileges.
        try {
            DB::query('SELECT 1 FROM cms_remember_login LIMIT 1');
            return;
        } catch (PDOException $error) {
            // A fresh database needs the one-time table creation below.
        }
        DB::query('CREATE TABLE IF NOT EXISTS cms_remember_login (
            token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
            user_id INT NOT NULL,
            credential_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            expires_at BIGINT NOT NULL,
            INDEX (user_id), INDEX (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    private static function cookie(string $value, int $expires): bool
    {
        return setcookie(self::COOKIE, $value, [
            'expires' => $expires, 'path' => '/wccms/',
            'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }

    private static function tokenHash(): ?string
    {
        $token = $_COOKIE[self::COOKIE] ?? '';
        return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/D', $token)
            ? hash('sha256', $token) : null;
    }

    private static function clearIdentity(): void
    {
        unset($_SESSION['useremail'], $_SESSION['user'],
            $_SESSION['cms_remember_hash'], $_SESSION['cms_remember_until']);
    }

    /** Forget this browser only, leaving other signed-in devices alone. */
    public static function forget(): void
    {
        $hashes = array_unique(array_filter([
            self::tokenHash(), $_SESSION['cms_remember_hash'] ?? null,
        ]));
        foreach ($hashes as $hash) {
            try { DB::query('DELETE FROM cms_remember_login WHERE token_hash = ?', [$hash]); }
            catch (PDOException $error) { error_log('CMS remembered login could not be revoked.'); }
        }
        if (isset($_COOKIE[self::COOKIE]) || isset($_SESSION['cms_remember_hash'])) {
            self::cookie('', time() - 3600);
        }
        unset($_COOKIE[self::COOKIE], $_SESSION['cms_remember_hash'], $_SESSION['cms_remember_until']);
    }

    /** Call only after the chosen sign-in method and any required second factor have passed. */
    public static function completeLogin(array $user, bool $remember): bool
    {
        self::forget();
        session_regenerate_id(true);
        $_SESSION['useremail'] = $user['username'];
        $_SESSION['user'] = trim($user['firstname'] . ' ' . $user['surname']);
        unset($_SESSION['cms_login_pending']);
        if (!$remember) return true;

        $hash = null;
        try {
            self::install();
            DB::query('DELETE FROM cms_remember_login WHERE expires_at <= ?', [time()]);
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $expires = time() + self::LIFETIME;
            DB::query('INSERT INTO cms_remember_login (token_hash, user_id, credential_hash, expires_at)
                VALUES (?, ?, ?, ?)', [$hash, $user['id'], hash('sha256', $user['password']), $expires]);
            if (!self::cookie($token, $expires)) throw new RuntimeException('Cookie unavailable');
            $_SESSION['cms_remember_hash'] = $hash;
            $_SESSION['cms_remember_until'] = $expires;
            return true;
        } catch (Throwable $error) {
            if ($hash !== null) {
                try { DB::query('DELETE FROM cms_remember_login WHERE token_hash = ?', [$hash]); }
                catch (PDOException $ignored) { /* Normal login still succeeds. */ }
            }
            error_log('CMS seven-day login could not be enabled. Check database table permissions and cookie headers.');
            return false;
        }
    }

    /** Restore a lost session; also enforce absolute expiry and account changes on existing sessions. */
    public static function resume(): void
    {
        $rememberedSession = isset($_SESSION['cms_remember_hash']);
        if (isset($_SESSION['useremail']) && !$rememberedSession) return;
        if (!isset($_COOKIE[self::COOKIE]) && !$rememberedSession) return;
        $hash = $rememberedSession ? $_SESSION['cms_remember_hash'] : self::tokenHash();
        $user = false;
        try {
            if ($hash !== null) {
                $user = DB::query('SELECT u.*, r.credential_hash, r.expires_at
                    FROM cms_remember_login r JOIN cms_adminlogin u ON u.id = r.user_id
                    WHERE r.token_hash = ? AND r.expires_at > ? AND u.archived = 0', [$hash, time()])->fetch(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $error) {
            error_log('CMS remembered login could not be checked.');
        }
        if (!$user || !hash_equals($user['credential_hash'], hash('sha256', $user['password']))) {
            self::forget();
            self::clearIdentity();
            return;
        }
        if (!$rememberedSession) session_regenerate_id(true);
        $_SESSION['useremail'] = $user['username'];
        $_SESSION['user'] = trim($user['firstname'] . ' ' . $user['surname']);
        $_SESSION['cms_remember_hash'] = $hash;
        $_SESSION['cms_remember_until'] = (int) $user['expires_at'];
        // Keep the original expiry: returning to the site never extends seven days.
    }
}
