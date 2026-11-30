<?php
declare(strict_types=1);

// php bin/db.php init   — создать БД php_lab14 и таблицу courses
// php bin/db.php reset  — очистить courses (только если БД = php_lab14)
require __DIR__ . '/../src/bootstrap.php';

use App\Database;

set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL);
    exit(1);
});

$cmd = $argv[1] ?? '';
$dsn = Database::dsn();
preg_match('/dbname=([^;]+)/', $dsn, $m);
$db = $m[1] ?? '';

if ($cmd === 'init') {
    $serverDsn = preg_replace('/dbname=[^;]+;?/', '', $dsn);
    $pdo = Database::connect($serverDsn);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $db . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . $db . '`');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS courses (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          code VARCHAR(10) NOT NULL,
          title VARCHAR(150) NOT NULL,
          credits TINYINT UNSIGNED NOT NULL,
          UNIQUE KEY uq_courses_code (code)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    echo "OK: database $db and table courses are ready\n";
} elseif ($cmd === 'reset') {
    if ($db !== 'php_lab14') {
        fwrite(STDERR, "REFUSED: reset is allowed only for database php_lab14 (got '$db')\n");
        exit(1);
    }
    Database::connect()->exec('TRUNCATE TABLE courses');
    echo "OK: courses truncated in $db\n";
} else {
    fwrite(STDERR, "Usage: php bin/db.php init|reset\n");
    exit(1);
}