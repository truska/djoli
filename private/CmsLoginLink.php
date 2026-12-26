<?php
/** One-time email sign-in tokens. Raw tokens are emailed, never stored in the database. */
final class CmsLoginLink
{
    public const LIFETIME = 15 * 60;
    public const MESSAGE = 'If this email matches an account, a sign-in link will arrive shortly. The link works once and expires in 15 minutes.';

    public static function install(): void
    {
        try { DB::query('SELECT 1 FROM cms_login_link LIMIT 1'); return; }
        catch (PDOException $error) { /* First use installs the table. */ }
        DB::query('CREATE TABLE IF NOT EXISTS cms_login_link (
            token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
            user_id INT NOT NULL,
            credential_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            remember_login TINYINT NOT NULL DEFAULT 0,
            created_at BIGINT NOT NULL,
            expires_at BIGINT NOT NULL,
            consumed_at BIGINT NULL,
            request_ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            INDEX (user_id, created_at), INDEX (request_ip_hash, created_at), INDEX (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    /** Use only configured site names, with explicit development/staging names. */
    public static function trustedOrigin(array $prefs, string $requestedOrigin): ?string
    {
        $parts = parse_url($requestedOrigin);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path'] ?? '', ['', '/'], true)) return null;
        $host = strtolower($parts['host'] ?? '');
        if (!preg_match('/\A[a-z0-9.-]+\z/D', $host)) return null;
        $allowed = ['dev-djoli.witecanvas.com', 'djoli.witecanvas.com', 'staging-djoli.witecanvas.com'];
        foreach (['prefSiteUrl', 'prefURL', 'prefDomain'] as $name) {
            $value = trim((string) ($prefs[$name] ?? ''));
            $configured = parse_url(str_contains($value, '://') ? $value : 'https://' . $value, PHP_URL_HOST);
            if (is_string($configured)) $allowed[] = strtolower($configured);
        }
        if (!in_array($host, $allowed, true)) return null;
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        return 'https://' . $host . $port;
    }

    /** The caller always shows the same result, including unknown/archived accounts. */
    public static function request(string $username, array $prefs, string $origin, bool $remember, ?callable $mailer = null): void
    {
        $username = trim($username);
        $from = filter_var($prefs['prefManagerEmail'] ?? '', FILTER_VALIDATE_EMAIL);
        $origin = self::trustedOrigin($prefs, $origin);
        if (!$origin || !$from || !filter_var($username, FILTER_VALIDATE_EMAIL)) return;
        $hash = null;
        try {
            self::install();
            $user = DB::query('SELECT * FROM cms_adminlogin WHERE username = ? AND archived = 0', [$username])->fetch(PDO::FETCH_ASSOC);
            if (!$user) return;
            $now = time();
            $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            if (DB::query('SELECT COUNT(*) FROM cms_login_link WHERE user_id = ? AND created_at > ?', [$user['id'], $now - 60])->fetchColumn() > 0
                || DB::query('SELECT COUNT(*) FROM cms_login_link WHERE request_ip_hash = ? AND created_at > ?', [$ipHash, $now - self::LIFETIME])->fetchColumn() >= 5) return;
            DB::query('DELETE FROM cms_login_link WHERE created_at < ?', [$now - 86400]);
            // A newer request replaces older unused links, without losing rate-limit history.
            DB::query('UPDATE cms_login_link SET consumed_at = ? WHERE user_id = ? AND consumed_at IS NULL', [$now, $user['id']]);
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            DB::query('INSERT INTO cms_login_link (token_hash,user_id,credential_hash,remember_login,created_at,expires_at,consumed_at,request_ip_hash)
                VALUES (?,?,?,?,?,?,NULL,?)', [$hash, $user['id'], hash('sha256', $user['password']), (int) $remember, $now, $now + self::LIFETIME, $ipHash]);
            $link = $origin . '/wccms/login-link.php?token=' . $token;
            $body = "You requested a CMS sign-in link.\n\nOpen this link, then choose Continue to sign in:\n" . $link
                . "\n\nThis link works once and expires in 15 minutes."
                . ($remember ? "\nYou selected seven-day login for the browser that opens the link." : '')
                . "\n\nIf you did not request this, you can ignore this email.\n";
            $headers = "From: $from\r\nContent-Type: text/plain; charset=UTF-8";
            $sent = $mailer ? $mailer($user['username'], 'Your CMS sign-in link', $body, $headers)
                : mail($user['username'], 'Your CMS sign-in link', $body, $headers);
            if (!$sent) throw new RuntimeException('Email unavailable');
        } catch (Throwable $error) {
            if ($hash !== null) {
                try { DB::query('UPDATE cms_login_link SET consumed_at = ? WHERE token_hash = ?', [time(), $hash]); }
                catch (Throwable $ignored) { /* Do not disclose account or token details. */ }
            }
            error_log('CMS email sign-in could not be sent. Check mail delivery and database permissions.');
        }
    }

    /** Atomic single-use claim; opening the email's GET link does not claim it. */
    public static function consume(string $token): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/D', $token)) return null;
        try {
            $hash = hash('sha256', $token);
            $user = DB::query('SELECT u.*, l.credential_hash, l.remember_login FROM cms_login_link l
                JOIN cms_adminlogin u ON u.id = l.user_id
                WHERE l.token_hash = ? AND l.expires_at > ? AND l.consumed_at IS NULL AND u.archived = 0', [$hash, time()])->fetch(PDO::FETCH_ASSOC);
            if (!$user || !hash_equals($user['credential_hash'], hash('sha256', $user['password']))) return null;
            $claimed = DB::query('UPDATE cms_login_link SET consumed_at = ? WHERE token_hash = ? AND consumed_at IS NULL AND expires_at > ?', [time(), $hash, time()]);
            if ($claimed->rowCount() !== 1) return null;
            return ['user' => $user, 'remember' => (bool) $user['remember_login']];
        } catch (Throwable $error) {
            error_log('CMS email sign-in could not be verified.');
            return null;
        }
    }
}
