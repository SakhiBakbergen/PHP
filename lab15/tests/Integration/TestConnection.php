<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Database;
use PDO;

/** Подключается только к БД из allow-list и только при APP_ENV=test. */
final class TestConnection
{
    public static function isConfigured(): bool
    {
        return getenv('TEST_DB_DSN') !== false && getenv('TEST_DB_DSN') !== '';
    }

    public static function create(): PDO
    {
        if (getenv('APP_ENV') !== 'test') {
            throw new \RuntimeException('Отказ: APP_ENV должен быть test');
        }
        $dsn = (string) getenv('TEST_DB_DSN');
        $allowed = array_filter(array_map('trim', explode(',', (string) (getenv('TEST_DB_ALLOWED') ?: 'php_lab15_test'))));
        if (preg_match('/(?:^|;)dbname=([^;]+)/', $dsn, $m) !== 1 || !in_array($m[1], $allowed, true)) {
            throw new \RuntimeException('Отказ: БД не входит в allow-list тестовых БД');
        }
        if (preg_match('/(?:^|[:;])host=(127\.0\.0\.1|localhost)(?:;|$)/', $dsn) !== 1) {
            throw new \RuntimeException('Отказ: тесты разрешены только на локальном хосте');
        }
        return Database::connect($dsn, (string) getenv('TEST_DB_USER'), (string) (getenv('TEST_DB_PASSWORD') ?: ''));
    }
}
