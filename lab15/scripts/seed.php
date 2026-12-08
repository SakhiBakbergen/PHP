<?php
declare(strict_types=1);
// Синтетические данные: php scripts/seed.php [N=1000]. Детерминированный seed => одинаковый набор до/после.
require __DIR__ . '/../vendor/autoload.php';

use App\{Database, Env};

Env::load(__DIR__ . '/../' . (Env::get('ENV_FILE', '.env') ?? '.env'));
if (!in_array(Env::get('APP_ENV'), ['test', 'staging'], true)) {
    fwrite(STDERR, "Отказ: seed только для APP_ENV=test|staging\n");
    exit(2);
}
$n = (int) ($argv[1] ?? 1000);
mt_srand(15);
$pdo = Database::fromEnv();
$pdo->beginTransaction();
$stmt = $pdo->prepare('INSERT IGNORE INTO courses (code, title, credits) VALUES (?, ?, ?)');
for ($i = 1; $i <= $n; $i++) {
    $stmt->execute([sprintf('SYN%04d', $i), sprintf('Synthetic course %05d', mt_rand(0, 99999)), mt_rand(1, 15)]);
}
$pdo->commit();
echo 'Строк в courses: ' . $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn() . "\n";
