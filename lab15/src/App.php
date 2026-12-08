<?php
declare(strict_types=1);

namespace App;

use App\Exception\BadRequestException;
use App\Exception\DuplicateCodeException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;

final class App
{
    public const VERSION = '1.0.0-B';

    public function __construct(private readonly string $root)
    {
    }

    public function run(): void
    {
        $start = hrtime(true);
        $requestId = bin2hex(random_bytes(8));
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        Env::load($this->root . '/' . (Env::get('ENV_FILE', '.env') ?? '.env'));
        $logger = new Logger($this->root . '/storage/logs/app.log');
        $route = 'unknown';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        try {
            $request = Request::fromGlobals();
            $method = $request->method;
            $router = new Router();
            (require $this->root . '/config/routes.php')($router, fn() => $this->controller());
            $match = $router->match($request->method, $request->path);
            $route = $match['route'];

            if ($match['handler'] === null) {
                $response = $match['allowed'] === []
                    ? $this->error(404, 'not_found', 'Resource not found', $requestId)
                    : $this->error(405, 'method_not_allowed', 'Method not allowed', $requestId, [], ['Allow' => implode(', ', array_unique($match['allowed']))]);
            } else {
                $response = ($match['handler'])($request, ...$match['params']);
            }
        } catch (BadRequestException $e) {
            $response = $this->error($e->status, $e->problem, $e->getMessage(), $requestId);
        } catch (ValidationException $e) {
            $response = $this->error(422, 'validation_failed', 'Validation failed', $requestId, $e->fields);
        } catch (NotFoundException) {
            $response = $this->error(404, 'not_found', 'Resource not found', $requestId);
        } catch (DuplicateCodeException) {
            $response = $this->error(409, 'duplicate_code', 'Course code already exists', $requestId);
        } catch (\Throwable $e) {
            $logger->log('error', [
                'request_id' => $requestId,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'at' => basename($e->getFile()) . ':' . $e->getLine(),
            ]);
            $response = $this->error(500, 'internal_error', 'Internal server error', $requestId);
        }

        $response->send($requestId);
        $logger->log('info', [
            'request_id' => $requestId,
            'method' => $method,
            'route' => $route,
            'status' => $response->status,
            'duration_ms' => round((hrtime(true) - $start) / 1_000_000, 2),
            'version' => self::VERSION,
        ]);
    }

    private function controller(): CourseController
    {
        $repo = new PdoCourseRepository(Database::fromEnv());
        return new CourseController(new CourseService($repo, new CourseValidator()));
    }

    /** @param array<string,string> $fields @param array<string,string> $headers */
    private function error(int $status, string $code, string $message, string $requestId, array $fields = [], array $headers = []): Response
    {
        $err = ['code' => $code, 'message' => $message, 'request_id' => $requestId];
        if ($fields !== []) {
            $err['fields'] = $fields;
        }
        return new Response($status, ['error' => $err], $headers);
    }
}
