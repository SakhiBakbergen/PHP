<?php
declare(strict_types=1);

use App\Router;

/** Контроллер создаётся лениво: 404/405 не открывают соединение с БД. */
return static function (Router $router, callable $controller): void {
    $router->add('GET', '/api/courses', fn($r) => $controller()->index($r));
    $router->add('POST', '/api/courses', fn($r) => $controller()->store($r));
    $router->add('GET', '/api/courses/{id}', fn($r, $id) => $controller()->show($r, $id));
    $router->add('PUT', '/api/courses/{id}', fn($r, $id) => $controller()->update($r, $id));
    $router->add('DELETE', '/api/courses/{id}', fn($r, $id) => $controller()->destroy($r, $id));
};
