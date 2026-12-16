<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Exceptions\HttpException;

/** @var App\Core\Container $container */
$container = require dirname(__DIR__) . '/src/bootstrap.php';
$config = $container->get('config');

if ($config->app['cors_origin']) {
    header('Access-Control-Allow-Origin: ' . $config->app['cors_origin']);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-XSRF-TOKEN');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Vary: Origin');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

try {
    $container->get(Session::class)->start();

    $router = new Router(fn (string $class) => $container->get($class));
    (require dirname(__DIR__) . '/src/routes.php')($router);

    $response = $router->dispatch(Request::fromGlobals());
} catch (HttpException $e) {
    $response = Response::error($e->getMessage(), $e->getStatus(), $e->getDetails());
} catch (Throwable $e) {
    error_log((string) $e);
    $response = Response::error($config->app['debug'] ? $e->getMessage() : 'Internal server error.', 500);
}

$response->send();
