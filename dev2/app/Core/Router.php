<?php
declare(strict_types=1);

namespace Atlas\Core;

use Atlas\Middleware\Middleware;

final class Router
{
    /** @var array<int, array{method:string, regex:string, handler:callable|array, middleware:array}> */
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, callable|array $handler, array $middleware): void
    {
        $segments = array_map(
            static function (string $segment): string {
                if (preg_match('/^\{(\w+)\}$/', $segment, $m) === 1) {
                    return '(?P<' . $m[1] . '>[^/]+)';
                }
                return preg_quote($segment, '#');
            },
            explode('/', trim($path, '/'))
        );

        $this->routes[] = [
            'method'     => $method,
            'regex'      => '#^/' . implode('/', $segments) . '$#',
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method  = $request->method() === 'HEAD' ? 'GET' : $request->method();
        $path    = $request->path();
        $allowed = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowed[$route['method']] = true;
                continue;
            }

            $request->setParams(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

            foreach ($route['middleware'] as $middleware) {
                $instance = is_string($middleware) ? new $middleware() : $middleware;
                if (!$instance instanceof Middleware) {
                    throw new \LogicException('Middleware must implement ' . Middleware::class);
                }
                $instance->handle($request);
            }

            $this->invoke($route['handler'], $request);
            return;
        }

        if ($allowed !== []) {
            if (!headers_sent()) {
                header('Allow: ' . implode(', ', array_keys($allowed)));
            }
            Response::abort(405, 'Phương thức không được hỗ trợ cho đường dẫn này.');
        }

        Response::notFound();
    }

    private function invoke(callable|array $handler, Request $request): void
    {
        if (is_array($handler) && !is_callable($handler)) {
            [$class, $method] = $handler;
            $controller = is_object($class) ? $class : new $class();
            $controller->$method($request);
            return;
        }

        $handler($request);
    }
}
