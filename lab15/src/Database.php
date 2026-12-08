<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    public static function connect(string $dsn, string $user, string $password): PDO
    {
        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            // UPDATE тем же значением не должен давать «0 затронутых строк» -> ложный 404
            PDO::MYSQL_ATTR_FOUND_ROWS => true,
        ]);
    }

    public static function fromEnv(): PDO
    {
        return self::connect(Env::require('DB_DSN'), Env::require('DB_USER'), Env::get('DB_PASSWORD', '') ?? '');
    }
}
