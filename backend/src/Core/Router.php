<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;
use App\Middleware\MiddlewareInterface;
use Closure;

final class Router
{
    private array $routes = [];

    /** @param Closure(string): object $resolver builds controllers / middleware by class name */
    public function __construct(private readonly Closure $resolver)
    {
    }

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function patch(string $path, array $handler, array $middleware = []): void
    {
        $this->add('PATCH', $path, $handler, $middleware);
    }

    public function delete(string $path, array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $request->path(), $matches)) {
                continue;
            }
            $pathMatched = true;

            if ($route['method'] !== $request->method()) {
                continue;
            }

            $request->setRouteParams(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

            foreach ($route['middleware'] as $middleware) {
                [$class, $arg] = array_pad(explode(':', $middleware, 2), 2, null);
                /** @var MiddlewareInterface $instance */
                $instance = ($this->resolver)($class);
                $instance->handle($request, $arg);
            }

            [$controllerClass, $action] = $route['handler'];
            return ($this->resolver)($controllerClass)->$action($request);
        }

        throw $pathMatched
            ? new HttpException('Method not allowed.', 405)
            : HttpException::notFound('Endpoint not found.');
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $pattern = preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $path);
        $this->routes[] = [
            'method'     => $method,
            'pattern'    => '#^' . $pattern . '$#',
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }
}
