<?php
/** Isolated authentication regression checks; no application database or users are touched. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../../private/CmsRememberLogin.php';
final class DB
{
    public static PDO $connection;
    public static function query(string $sql, array $parameters = []): PDOStatement
    {
        if (str_starts_with($sql, 'CREATE TABLE IF NOT EXISTS cms_remember_login')) {
            $sql = 'CREATE TABLE IF NOT EXISTS cms_remember_login (
                token_hash TEXT PRIMARY KEY, user_id INTEGER, credential_hash TEXT, expires_at INTEGER)';
        }
        $statement = self::$connection->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }
}
function checkRemember(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
DB::$connection = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
DB::query('CREATE TABLE cms_adminlogin (id INTEGER PRIMARY KEY, username TEXT, password TEXT, firstname TEXT, surname TEXT, archived INTEGER)');
$user = ['id' => 1, 'username' => 'remember-test@example.invalid', 'password' => 'test-password-fingerprint', 'firstname' => 'Test', 'surname' => 'User', 'archived' => 0];
DB::query('INSERT INTO cms_adminlogin VALUES (?, ?, ?, ?, ?, ?)', array_values($user));
CmsRememberLogin::install();
session_start();
$firstSession = session_id();
checkRemember(CmsRememberLogin::completeLogin($user, false), 'Normal login failed');
checkRemember(session_id() !== $firstSession, 'Session ID was not renewed');
checkRemember(DB::query('SELECT COUNT(*) FROM cms_remember_login')->fetchColumn() == 0, 'Unchecked option created a token');
checkRemember(CmsRememberLogin::completeLogin($user, true), 'Persistent login failed');
$issued = DB::query('SELECT * FROM cms_remember_login')->fetch(PDO::FETCH_ASSOC);
checkRemember(strlen($issued['token_hash']) === 64, 'Missing token hash');
checkRemember($issued['credential_hash'] === hash('sha256', $user['password']), 'Password-change binding missing');
checkRemember(abs($issued['expires_at'] - time() - CmsRememberLogin::LIFETIME) < 3, 'Expiry is not seven days');
CmsRememberLogin::forget();
checkRemember(DB::query('SELECT COUNT(*) FROM cms_remember_login')->fetchColumn() == 0, 'Logout left a valid token');

function seedRemember(int $expires): void
{
    global $user;
    $_SESSION = [];
    $_COOKIE[CmsRememberLogin::COOKIE] = str_repeat('a', 64);
    DB::query('DELETE FROM cms_remember_login');
    DB::query('INSERT INTO cms_remember_login VALUES (?, ?, ?, ?)', [hash('sha256', str_repeat('a', 64)), 1, hash('sha256', $user['password']), $expires]);
}
$expires = time() + 300;
seedRemember($expires);
$before = session_id();
CmsRememberLogin::resume();
checkRemember($_SESSION['useremail'] === $user['username'] && $_SESSION['user'] === 'Test User', 'Session was not restored');
checkRemember(session_id() !== $before, 'Restored session reused its ID');
checkRemember($_SESSION['cms_remember_until'] === $expires, 'Restore extended expiry');
CmsRememberLogin::resume();
checkRemember(DB::query('SELECT expires_at FROM cms_remember_login')->fetchColumn() == $expires, 'Subsequent request extended expiry');
DB::query('UPDATE cms_remember_login SET expires_at = ?', [time() - 1]);
CmsRememberLogin::resume();
checkRemember(!isset($_SESSION['useremail']), 'An existing session outlived the seven-day token');
seedRemember(time() - 1);
CmsRememberLogin::resume();
checkRemember(!isset($_SESSION['useremail']), 'Expired token restored a session');
seedRemember(time() + 300);
DB::query('UPDATE cms_adminlogin SET password = ?', ['changed-password']);
CmsRememberLogin::resume();
checkRemember(!isset($_SESSION['useremail']), 'Password change did not invalidate token');
DB::query('UPDATE cms_adminlogin SET password = ?', [$user['password']]);
seedRemember(time() + 300);
DB::query('UPDATE cms_adminlogin SET archived = 1');
CmsRememberLogin::resume();
checkRemember(!isset($_SESSION['useremail']), 'Archived account restored a session');
DB::query('UPDATE cms_adminlogin SET archived = 0');
seedRemember(time() + 300);
$_COOKIE[CmsRememberLogin::COOKIE] = str_repeat('b', 64);
CmsRememberLogin::resume();
checkRemember(!isset($_SESSION['useremail']), 'Tampered token restored a session');
$_SESSION = [];
$_COOKIE[CmsRememberLogin::COOKIE] = ['invalid-array'];
CmsRememberLogin::resume();
checkRemember(!isset($_SESSION['useremail']), 'Malformed cookie restored a session');
seedRemember(time() + 300);
CmsRememberLogin::resume();
DB::query('DELETE FROM cms_adminlogin');
CmsRememberLogin::resume();
checkRemember(!isset($_SESSION['useremail']), 'Deleted account retained a remembered session');
session_destroy();
echo "PASS: opt-in, session renewal, hashed token, seven-day expiry, restoration, fixed deadline, logout, changed passwords, archived/deleted accounts, tampered and malformed cookies.\n";
