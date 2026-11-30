<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Database;
use App\Http\CourseController;
use App\Http\Json\ApiException;
use App\Http\Response;
use App\Http\Router;
use App\Logger;
use App\Repository\PdoCourseRepository;

$requestId = bin2hex(random_bytes(16));
$startedAt = hrtime(true);
header('X-Request-ID: ' . $requestId);

$logger = new Logger(ROOT . '/storage/api.log');
$router = new Router();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$controller = new CourseController(new PdoCourseRepository(static fn() => Database::connect()));
$router->add('GET', '/api/courses', [$controller, 'index']);
$router->add('POST', '/api/courses', [$controller, 'store']);
$router->add('GET', '/api/courses/{id}', [$controller, 'show']);
$router->add('PATCH', '/api/courses/{id}', [$controller, 'update']);
$router->add('DELETE', '/api/courses/{id}', [$controller, 'destroy']);

$exceptionClass = null;
try {
    $response = $router->dispatch($method, $path);
} catch (ApiException $e) {
    $response = Response::problem($e->status, $e->apiCode, $e->errors, $requestId, $e->headers);
} catch (Throwable $e) {
    // Клиенту — без деталей; в журнал — только класс исключения и request_id.
    $exceptionClass = get_class($e);
    $response = Response::problem(500, 'internal_error', [], $requestId);
}

$response->send();

$level = $response->status >= 500 ? 'error' : 'info';
$logger->log($level, $exceptionClass !== null ? 'api_failure' : 'request', [
    'request_id' => $requestId,
    'method' => $method,
    'route' => $router->currentRoute,
    'status' => $response->status,
    'duration_ms' => round((hrtime(true) - $startedAt) / 1e6, 2),
] + ($exceptionClass !== null ? ['exception_class' => $exceptionClass] : []));
