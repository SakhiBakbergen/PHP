<?php
declare(strict_types=1);

namespace App;

final class Router
{
    /** @var list<array{string,string,callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [$method, $pattern, $handler];
    }

    /**
     * @return array{handler:?callable,params:list<string>,route:string,allowed:list<string>}
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        foreach ($this->routes as [$routeMethod, $pattern, $handler]) {
            $regex = '#^' . preg_replace('#\{[a-z]+\}#', '(\d{1,10})', $pattern) . '$#';
            if (preg_match($regex, $path, $m) === 1) {
                if ($routeMethod === $method) {
                    return ['handler' => $handler, 'params' => array_slice($m, 1), 'route' => $pattern, 'allowed' => []];
                }
                $allowed[] = $routeMethod;
            }
        }
        return ['handler' => null, 'params' => [], 'route' => $allowed !== [] ? 'method_not_allowed' : 'not_found', 'allowed' => $allowed];
    }
}
