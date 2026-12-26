<?php
/** Shared PDO database access for the public site, quiz and CMS. */
class DB
{
    protected const CONFIG_FILE = __DIR__ . '/database-config.php';
    private static array $connections = [];

    public static function connection(): PDO
    {
        $key = static::class;
        if (!isset(self::$connections[$key])) {
            $config = require static::CONFIG_FILE;
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s',
                $config['host'], $config['database'], $config['charset']);
            self::$connections[$key] = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => true,
                // Existing SELECT row counts depend on MySQL buffered results.
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            ]);
        }
        return self::$connections[$key];
    }

    public static function query(string $sql, array $parameters = []): PDOStatement
    {
        return self::run(static::connection(), $sql, $parameters);
    }

    public static function run(PDO $connection, string $sql, array $parameters = []): PDOStatement
    {
        $statement = $connection->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }

    public static function testConnection(): string
    {
        try {
            static::query('SELECT 1');
            return 'OK';
        } catch (PDOException $exception) {
            error_log(static::class . ' connection failed: ' . $exception->getCode());
            return 'FAIL';
        }
    }

    /** For existing SQL builders; new queries should bind parameters instead. */
    public static function escape(PDO $connection, $value): string
    {
        return substr($connection->quote((string) $value), 1, -1);
    }

    public static function error(PDO $connection): string
    {
        return (string) ($connection->errorInfo()[2] ?? '');
    }
}
