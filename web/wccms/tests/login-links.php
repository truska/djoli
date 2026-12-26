<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../../private/CmsLoginLink.php';
final class DB
{
    public static PDO $connection;
    public static function query(string $sql, array $parameters = []): PDOStatement
    {
        if (str_starts_with($sql, 'CREATE TABLE IF NOT EXISTS cms_login_link')) {
            $sql = 'CREATE TABLE IF NOT EXISTS cms_login_link (token_hash TEXT PRIMARY KEY,user_id INTEGER,credential_hash TEXT,remember_login INTEGER,created_at INTEGER,expires_at INTEGER,consumed_at INTEGER,request_ip_hash TEXT)';
        }
        $statement = self::$connection->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }
}
function linkCheck(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
DB::$connection = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
DB::query('CREATE TABLE cms_adminlogin(id INTEGER PRIMARY KEY,username TEXT,password TEXT,firstname TEXT,surname TEXT,archived INTEGER)');
for ($i = 1; $i <= 6; $i++) DB::query('INSERT INTO cms_adminlogin VALUES (?,?,?,?,?,0)', [$i, 'user'.$i.'@example.invalid', 'password-'.$i, 'User', (string) $i]);
$prefs = ['prefManagerEmail' => 'sender@example.invalid', 'prefSiteUrl' => 'https://live.example.invalid'];
$origin = 'https://dev-djoli.witecanvas.com:28086';
$_SERVER['REMOTE_ADDR'] = '192.0.2.10';
$mail = [];
$mailer = function ($to, $subject, $body, $headers) use (&$mail) { $mail[] = compact('to','subject','body','headers'); return true; };
function capturedToken(): string {
    global $mail;
    preg_match('/token=([a-f0-9]{64})/', end($mail)['body'], $match);
    return $match[1] ?? '';
}
function freshLink(bool $remember = false): string {
    global $prefs, $origin, $mailer;
    DB::query('DELETE FROM cms_login_link');
    CmsLoginLink::request('user1@example.invalid', $prefs, $origin, $remember, $mailer);
    return capturedToken();
}
linkCheck(CmsLoginLink::trustedOrigin($prefs, $origin) === $origin, 'Development port lost');
linkCheck(CmsLoginLink::trustedOrigin($prefs, 'https://live.example.invalid') !== null, 'Configured live host rejected');
foreach (['https://evil.example','http://dev-djoli.witecanvas.com','https://someone@dev-djoli.witecanvas.com','https://dev-djoli.witecanvas.com/path'] as $bad) linkCheck(CmsLoginLink::trustedOrigin($prefs, $bad) === null, 'Untrusted email origin accepted');
CmsLoginLink::request('unknown@example.invalid', $prefs, $origin, false, $mailer);
linkCheck(count($mail) === 0, 'Unknown account received a link');
CmsLoginLink::request('user1@example.invalid', $prefs, $origin, true, $mailer);
$token = capturedToken();
$row = DB::query('SELECT * FROM cms_login_link')->fetch(PDO::FETCH_ASSOC);
linkCheck(strlen($token) === 64 && $row['token_hash'] === hash('sha256', $token), 'Token not stored as a hash');
linkCheck($row['token_hash'] !== $token && (int) $row['expires_at'] - (int) $row['created_at'] === 900, 'Token storage or expiry incorrect');
$count = count($mail);
CmsLoginLink::request('user1@example.invalid', $prefs, $origin, false, $mailer);
linkCheck(count($mail) === $count, 'Account send throttle failed');
$result = CmsLoginLink::consume($token);
linkCheck($result && $result['user']['id'] == 1 && $result['remember'], 'Valid link or remember preference lost');
linkCheck(CmsLoginLink::consume($token) === null, 'Token replay succeeded');
CmsLoginLink::request('user1@example.invalid', $prefs, $origin, false, $mailer);
linkCheck(count($mail) === $count, 'Consuming token bypassed send throttle');
$token = freshLink();
DB::query('UPDATE cms_login_link SET expires_at = ?', [time() - 1]);
linkCheck(CmsLoginLink::consume($token) === null, 'Expired link accepted');
$token = freshLink();
DB::query('UPDATE cms_adminlogin SET password = ? WHERE id = 1', ['changed']);
linkCheck(CmsLoginLink::consume($token) === null, 'Password change did not invalidate link');
DB::query('UPDATE cms_adminlogin SET password = ? WHERE id = 1', ['password-1']);
$token = freshLink();
DB::query('UPDATE cms_adminlogin SET archived = 1 WHERE id = 1');
linkCheck(CmsLoginLink::consume($token) === null, 'Archived account signed in');
$count = count($mail);
CmsLoginLink::request('user1@example.invalid', $prefs, $origin, false, $mailer);
linkCheck(count($mail) === $count, 'Archived account received a link');
DB::query('UPDATE cms_adminlogin SET archived = 0 WHERE id = 1');
$old = freshLink();
DB::query('UPDATE cms_login_link SET created_at = ?', [time() - 61]);
CmsLoginLink::request('user1@example.invalid', $prefs, $origin, false, $mailer);
linkCheck(CmsLoginLink::consume($old) === null, 'New request did not invalidate previous link');
linkCheck(CmsLoginLink::consume(capturedToken()) !== null, 'Replacement link failed');
DB::query('DELETE FROM cms_login_link');
$count = count($mail);
for ($i = 1; $i <= 6; $i++) CmsLoginLink::request('user'.$i.'@example.invalid', $prefs, $origin, false, $mailer);
linkCheck(count($mail) - $count === 5, 'Per-address send limit failed');
DB::query('DELETE FROM cms_login_link');
CmsLoginLink::request('user1@example.invalid', $prefs, $origin, false, static function () { return false; });
linkCheck(DB::query('SELECT consumed_at FROM cms_login_link')->fetchColumn() !== null, 'Failed email left an active token');
foreach (['', 'invalid', str_repeat('b', 64), "' OR 1=1 --"] as $bad) linkCheck(CmsLoginLink::consume($bad) === null, 'Malformed/unknown token accepted');
$token = freshLink();
DB::query('DELETE FROM cms_adminlogin WHERE id = 1');
linkCheck(CmsLoginLink::consume($token) === null, 'Deleted account signed in');
echo "PASS: trusted email origins, unknown/archived accounts, hashed token storage, 15-minute expiry, single use, remember preference, resend/IP throttles, replaced links, password changes, deleted accounts, malformed tokens and mail failures. No email was sent.\n";
