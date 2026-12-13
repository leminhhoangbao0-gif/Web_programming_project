<?php
declare(strict_types=1);

class Router
{
    /** @var array<string, array<string, array{handler:mixed,middleware:array}>> */
    private array $routes = [];

    public function get(string $path, mixed $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, mixed $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, mixed $handler, array $middleware): void
    {
        $this->routes[$method][$this->normalize($path)] = [
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = $this->normalize($path);

        $match = $this->match($method, $path);
        if ($match === null) {
            http_response_code(404);
            echo '404 - Page Not Found';
            return;
        }

        $request = \Atlas\Core\Request::capture();
        $request->setParams($match['params']);

        foreach ($match['middleware'] as $mw) {
            $instance = is_string($mw) ? new $mw() : $mw;
            // Support both handle(Request) and handle()
            $ref = new \ReflectionMethod($instance, 'handle');
            if ($ref->getNumberOfParameters() > 0) {
                $instance->handle($request);
            } else {
                $instance->handle();
            }
        }

        $handler = $match['handler'];
        if (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
            $controller = new $handler[0]();
            $handler = [$controller, $handler[1]];
        }

        if (is_callable($handler)) {
            $ref = $this->reflectCallable($handler);
            if ($ref !== null && $ref->getNumberOfParameters() > 0) {
                call_user_func($handler, $request);
            } else {
                call_user_func($handler);
            }
            return;
        }

        http_response_code(500);
        echo 'Route handler is not callable.';
    }

    /**
     * @return array{handler:mixed,middleware:array,params:array<string,string>}|null
     */
    private function match(string $method, string $path): ?array
    {
        $routes = $this->routes[$method] ?? [];

        if (isset($routes[$path])) {
            return [
                'handler' => $routes[$path]['handler'],
                'middleware' => $routes[$path]['middleware'],
                'params' => [],
            ];
        }

        foreach ($routes as $routePath => $route) {
            $params = $this->matchParams($routePath, $path);
            if ($params !== null) {
                return [
                    'handler' => $route['handler'],
                    'middleware' => $route['middleware'],
                    'params' => $params,
                ];
            }
        }

        return null;
    }

    /**
     * @return array<string,string>|null
     */
    private function matchParams(string $routePath, string $path): ?array
    {
        $routeParts = explode('/', trim($routePath, '/'));
        $pathParts = explode('/', trim($path, '/'));
        if (count($routeParts) !== count($pathParts)) {
            return null;
        }

        $params = [];
        foreach ($routeParts as $i => $routePart) {
            $value = $pathParts[$i] ?? '';
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $routePart, $m)) {
                $params[$m[1]] = urldecode($value);
                continue;
            }
            if ($routePart !== $value) {
                return null;
            }
        }
        return $params;
    }

    private function reflectCallable(mixed $handler): ?\ReflectionFunctionAbstract
    {
        try {
            if (is_array($handler)) {
                return new \ReflectionMethod($handler[0], $handler[1]);
            }
            if (is_string($handler) && str_contains($handler, '::')) {
                return new \ReflectionMethod($handler);
            }
            if ($handler instanceof \Closure || is_object($handler)) {
                return new \ReflectionMethod($handler, '__invoke');
            }
            if (is_string($handler) && function_exists($handler)) {
                return new \ReflectionFunction($handler);
            }
        } catch (\ReflectionException $e) {
            return null;
        }
        return null;
    }
}
