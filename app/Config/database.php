<?php
final class DatabaseUnavailable extends RuntimeException {}

class Database
{
    private static ?PDO $instance = null;

    public static function connect(): PDO
    {
        if (self::$instance === null) {
            $host = env('DB_HOST', '127.0.0.1');
            $port = env('DB_PORT', '3306');
            $name = env('DB_NAME', 'svpintranet');
            $user = env('DB_USER', 'root');
            $pass = env('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

            try {
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                if (in_array((int)($e->errorInfo[1] ?? $e->getCode()), [1040, 1203, 2002, 2003, 2006, 2013], true)) {
                    throw new DatabaseUnavailable('Database temporarily unavailable', 0, $e);
                }
                throw $e;
            }
        }
        return self::$instance;
    }
}
