<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database\ConnectionFactory;
use App\Exception\DuplicateIsbnException;
use App\Exception\NoCopiesException;
use App\Exception\NotFoundException;
use App\Repository\BookRepository;
use App\Security\Csrf;
use App\Service\BookService;
use App\Support\Html;
use App\Validation\BookValidator;

// --- Загрузка .env (локальная разработка; в Git файл не попадает) ---
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        putenv(trim($k) . '=' . trim($v));
    }
}

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

function h(string|int|null $value): string
{
    return Html::e($value);
}

function render(string $template, array $vars = [], int $status = 200): never
{
    http_response_code($status);
    extract($vars);
    ob_start();
    require __DIR__ . '/../templates/books/' . $template . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../templates/layout.php';
    exit;
}

function fail(int $status, string $message): never
{
    render('error', ['status' => $status, 'message' => $message, 'title' => "Ошибка $status"], $status);
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

// --- Маршрутизация: действие только из allowlist ---
$action = $_GET['action'] ?? 'index';
$allowed = ['index', 'show', 'create', 'store', 'edit', 'update', 'delete', 'issue'];
if (!is_string($action) || !in_array($action, $allowed, true)) {
    fail(404, 'Страница не найдена');
}

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if (in_array($action, ['store', 'update', 'delete', 'issue'], true)) {
    if (!$isPost) {
        fail(405, 'Метод не разрешён');
    }
    if (!Csrf::verify($_POST['csrf'] ?? null)) {
        fail(403, 'Операция отклонена: неверный CSRF-токен');
    }
}

try {
    $pdo = ConnectionFactory::create();
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getCode()); // без DSN и пароля
    fail(503, 'Сервис временно недоступен. Попробуйте позже.');
}

$repo = new BookRepository($pdo);
$service = new BookService($repo, new BookValidator());
$id = (int) ($_GET['id'] ?? 0);

try {
    switch ($action) {
        case 'index':
            $search = trim((string) ($_GET['q'] ?? ''));
            $sort = (string) ($_GET['sort'] ?? 'title');
            $perPage = 10;
            $total = $repo->count($search);
            $pages = max(1, (int) ceil($total / $perPage));
            $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
            $books = $repo->findAll($search, $sort, $perPage, ($page - 1) * $perPage);
            render('index', compact('books', 'search', 'sort', 'page', 'pages', 'total') + ['title' => 'Каталог книг']);

        case 'show':
            $book = $repo->find($id) ?? fail(404, 'Книга не найдена');
            $loans = $repo->loansFor($id);
            $flash = $_GET['msg'] ?? null;
            render('show', compact('book', 'loans', 'flash') + ['title' => $book['title'], 'issueError' => null]);

        case 'create':
            render('form', ['book' => ['isbn' => '', 'title' => '', 'author' => '', 'copies' => 1],
                'errors' => [], 'formAction' => 'store', 'title' => 'Добавить книгу']);

        case 'store':
            $result = $service->create($_POST);
            if ($result['errors'] !== []) {
                render('form', ['book' => $result['data'], 'errors' => $result['errors'],
                    'formAction' => 'store', 'title' => 'Добавить книгу'], 422);
            }
            redirect('index.php?action=show&id=' . $result['id'] . '&msg=created');

        case 'edit':
            $book = $repo->find($id) ?? fail(404, 'Книга не найдена');
            render('form', ['book' => $book, 'errors' => [], 'formAction' => 'update&id=' . $id,
                'title' => 'Изменить книгу']);

        case 'update':
            $result = $service->update($id, $_POST);
            if ($result['errors'] !== []) {
                render('form', ['book' => $result['data'], 'errors' => $result['errors'],
                    'formAction' => 'update&id=' . $id, 'title' => 'Изменить книгу'], 422);
            }
            redirect('index.php?action=show&id=' . $id . '&msg=updated');

        case 'delete':
            $service->delete($id);
            redirect('index.php?msg=deleted');

        case 'issue':
            $error = $service->issue($id, (string) ($_POST['reader'] ?? ''));
            if ($error !== null) {
                $book = $repo->find($id) ?? fail(404, 'Книга не найдена');
                render('show', ['book' => $book, 'loans' => $repo->loansFor($id), 'flash' => null,
                    'title' => $book['title'], 'issueError' => $error], 422);
            }
            redirect('index.php?action=show&id=' . $id . '&msg=issued');
    }
} catch (NotFoundException) {
    fail(404, 'Книга не найдена');
} catch (DuplicateIsbnException) {
    $book = array_merge(['isbn' => '', 'title' => '', 'author' => '', 'copies' => 0], $_POST);
    render('form', ['book' => $book, 'errors' => ['isbn' => 'Книга с таким ISBN уже существует.'],
        'formAction' => $action === 'update' ? 'update&id=' . $id : 'store',
        'title' => 'Конфликт данных'], 409);
} catch (NoCopiesException) {
    fail(409, 'Свободных экземпляров нет, выдача невозможна.');
} catch (Throwable $e) {
    error_log(get_class($e) . ': ' . $e->getMessage()); // диагностика только в журнал
    fail(500, 'Внутренняя ошибка сервера.');
}
