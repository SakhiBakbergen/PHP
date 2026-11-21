<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database\ConnectionFactory;
use App\Exception\DuplicateIsbnException;
use App\Exception\NoCopiesException;
use App\Repository\BookRepository;
use App\Support\Html;
use App\Validation\BookValidator;

// Подхватываем .env, если он есть
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (!str_starts_with(trim($line), '#') && str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            putenv(trim($k) . '=' . trim($v));
        }
    }
}

$passed = 0;
$failed = 0;

function check(int $no, string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        echo "[OK]   #$no $name\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "[FAIL] #$no $name: " . $e->getMessage() . "\n";
        $failed++;
    }
}

function ok(bool $cond, string $msg = 'assertion failed'): void
{
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
}

$pdo = ConnectionFactory::create();
$repo = new BookRepository($pdo);
$validator = new BookValidator();

$pdo->exec("DELETE FROM books WHERE isbn LIKE '999%'");

$valid = ['isbn' => '9990000000011', 'title' => 'Тестовая книга', 'author' => 'Автор А.', 'copies' => 3];

check(1, 'Корректное создание: строка сохранена, получен ID', function () use ($repo, $valid) {
    $id = $repo->create($valid);
    ok($id > 0, 'ID не получен');
    ok($repo->find($id)['title'] === 'Тестовая книга');
});

check(2, 'Пустое поле: ошибка до SQL', function () use ($validator) {
    $r = $validator->validate(['isbn' => '9990000000028', 'title' => '', 'author' => 'X', 'copies' => 1]);
    ok(isset($r['errors']['title']));
});

check(3, 'Дубликат ISBN: DuplicateIsbnException', function () use ($repo, $valid) {
    try {
        $repo->create($valid);
    } catch (DuplicateIsbnException) {
        return;
    }
    throw new \RuntimeException('Исключение не выброшено');
});

check(4, 'Чтение существующего ID', function () use ($pdo, $repo) {
    $id = (int) $pdo->query("SELECT id FROM books WHERE isbn='9990000000011'")->fetchColumn();
    ok($repo->find($id)['author'] === 'Автор А.');
});

check(5, 'Неизвестный ID: null (404 в контроллере)', function () use ($repo) {
    ok($repo->find(999999999) === null);
});

check(6, 'Изменение значений: поля сохранены', function () use ($pdo, $repo, $valid) {
    $id = (int) $pdo->query("SELECT id FROM books WHERE isbn='9990000000011'")->fetchColumn();
    ok($repo->update($id, ['title' => 'Новое название', 'copies' => 5] + $valid));
    $row = $repo->find($id);
    ok($row['title'] === 'Новое название' && (int) $row['copies'] === 5);
});

check(7, 'Прежние значения: нет ложной ошибки rowCount', function () use ($pdo, $repo, $valid) {
    $id = (int) $pdo->query("SELECT id FROM books WHERE isbn='9990000000011'")->fetchColumn();
    $same = $repo->find($id);
    ok($repo->update($id, ['isbn' => $same['isbn'], 'title' => $same['title'],
        'author' => $same['author'], 'copies' => (int) $same['copies']]));
});

check(8, 'Удаление записи: удалена одна строка', function () use ($repo, $pdo) {
    $id = $repo->create(['isbn' => '9990000000035', 'title' => 'Удалить', 'author' => 'X', 'copies' => 1]);
    ok($repo->delete($id) === true);
    ok($repo->find($id) === null);
    ok($repo->delete($id) === false, 'повторное удаление должно вернуть false');
});

check(9, 'SQL-фрагмент в поиске обработан как текст', function () use ($repo) {
    $rows = $repo->findAll("' OR 1=1 --");
    ok($rows === [], 'SQL-фрагмент не должен находить записи');
    $repo->findAll('100%_test');
});

check(10, 'script в title: экранируется при выводе', function () use ($repo) {
    $id = $repo->create(['isbn' => '9990000000042', 'title' => '<script>alert(1)</script>', 'author' => 'X', 'copies' => 1]);
    $title = $repo->find($id)['title'];
    ok($title === '<script>alert(1)</script>', 'в БД хранится как есть');
    ok(!str_contains(Html::e($title), '<script>'), 'HTML не экранирован');
});

check(11, 'Неверная сортировка: поле по умолчанию', function () use ($repo) {
    $rows = $repo->findAll('', 'title; DROP TABLE books', 5, 0);
    ok(is_array($rows));
    ok($repo->count() >= 1, 'таблица должна существовать');
});

check(12, 'Ошибка второго шага: транзакция отменена (rollback)', function () use ($pdo, $repo, $valid) {
    $id = (int) $pdo->query("SELECT id FROM books WHERE isbn='9990000000011'")->fetchColumn();
    $before = (int) $repo->find($id)['copies'];
    try {
        // action длиннее 40 символов нарушает второй INSERT
        $repo->issueWithLog($id, 'Читатель', str_repeat('x', 60));
        throw new \RuntimeException('Ошибка не возникла');
    } catch (\PDOException) {
        // ожидаемо
    }
    ok((int) $repo->find($id)['copies'] === $before, 'copies изменились, rollback не сработал');
    $n = $pdo->prepare('SELECT COUNT(*) FROM loan_log WHERE book_id = :id');
    $n->execute(['id' => $id]);
    ok((int) $n->fetchColumn() === 0, 'в журнале не должно быть записи');
});

check(13, 'Успешная выдача: copies -1 и запись в журнале (commit)', function () use ($pdo, $repo) {
    $id = (int) $pdo->query("SELECT id FROM books WHERE isbn='9990000000011'")->fetchColumn();
    $before = (int) $repo->find($id)['copies'];
    $repo->issueWithLog($id, 'Иванов И.');
    ok((int) $repo->find($id)['copies'] === $before - 1);
    ok(count($repo->loansFor($id)) === 1);
});

check(14, 'Выдача при нулевом остатке: NoCopiesException', function () use ($repo) {
    $id = $repo->create(['isbn' => '9990000000059', 'title' => 'Нет в наличии', 'author' => 'X', 'copies' => 0]);
    try {
        $repo->issueWithLog($id, 'Петров П.');
    } catch (NoCopiesException) {
        return;
    }
    throw new \RuntimeException('Исключение не выброшено');
});

// Очистка тестовых данных
$pdo->exec("DELETE FROM loan_log WHERE book_id IN (SELECT id FROM books WHERE isbn LIKE '999%')");
$pdo->exec("DELETE FROM books WHERE isbn LIKE '999%'");

echo "\nИтого: $passed успешно, $failed с ошибками\n";
exit($failed === 0 ? 0 : 1);
