<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    public static function dsn(): string
    {
        return getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=php_lab14;charset=utf8mb4';
    }

    public static function connect(?string $dsn = null): PDO
    {
        return new PDO($dsn ?? self::dsn(), getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 3,
        ]);
    }
}
