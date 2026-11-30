<?php
declare(strict_types=1);

namespace App\Http;

use App\Http\Json\ApiException;

final class Router
{
    /** @var array<int, array{string,string,callable,string}> */
    private array $routes = [];
    /** Нормализованное имя маршрута для журнала */
    public string $currentRoute = 'unmatched';

    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . preg_replace('/\{(\w+)\}/', '(?P<$1>[1-9][0-9]{0,17})', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $pattern];
    }

    public function dispatch(string $method, string $path): Response
    {
        $allowed = [];
        foreach ($this->routes as [$m, $regex, $handler, $pattern]) {
            if (preg_match($regex, $path, $matches) !== 1) {
                continue;
            }
            $allowed[] = $m;
            if ($m === $method) {
                $this->currentRoute = $pattern;
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return $handler(...$params);
            }
        }
        if ($allowed !== []) {
            $allowed = array_values(array_unique($allowed));
            sort($allowed);
            throw new ApiException(405, 'method_not_allowed', [], ['Allow' => implode(', ', $allowed)]);
        }
        throw new ApiException(404, 'not_found');
    }
}
