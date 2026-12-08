<?php
declare(strict_types=1);
// Использование: ENV_FILE=.env.staging php scripts/migrate.php migrations/002_add_description.sql
require __DIR__ . '/../vendor/autoload.php';

use App\{Database, Env};

Env::load(__DIR__ . '/../' . (Env::get('ENV_FILE', '.env') ?? '.env'));
$env = Env::get('APP_ENV');
if (!in_array($env, ['test', 'staging'], true)) {
    fwrite(STDERR, "Отказ: миграции только для APP_ENV=test|staging (сейчас: " . ($env ?? 'не задан') . ")\n");
    exit(2);
}
$file = $argv[1] ?? null;
if ($file === null || !is_file($file)) {
    fwrite(STDERR, "Укажите SQL-файл миграции\n");
    exit(2);
}
$pdo = Database::fromEnv();
$db = $pdo->query('SELECT DATABASE()')->fetchColumn();
echo "БД: $db, файл: $file\n";
$pdo->exec((string) file_get_contents($file));
echo "OK\n";
