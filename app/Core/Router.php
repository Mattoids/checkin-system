<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, path:string, callback:callable|array{0:string,1:string}}> */
    private array $routes = [];
    private array $middleware = [];

    public function get(string $path, callable|array $callback): self
    {
        return $this->add('GET', $path, $callback);
    }

    public function post(string $path, callable|array $callback): self
    {
        return $this->add('POST', $path, $callback);
    }

    public function any(string $path, callable|array $callback): self
    {
        return $this->add('ANY', $path, $callback);
    }

    private function add(string $method, string $path, callable|array $callback): self
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'callback' => $callback,
        ];
        return $this;
    }

    public function middleware(callable $handler): self
    {
        $this->middleware[] = $handler;
        return $this;
    }

    public function dispatch(Request $request): mixed
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== 'ANY' && $route['method'] !== $method) {
                continue;
            }

            $params = $this->match($route['path'], $path);
            if ($params === null) {
                continue;
            }

            $request->setRouteParams($params);
            $_REQUEST = array_merge($_REQUEST, $params);

            foreach ($this->middleware as $middleware) {
                $result = $middleware($request, $route);
                if ($result !== null) {
                    return $result;
                }
            }

            return $this->run($route['callback'], $request, $params);
        }

        return Response::error('Page not found', 404);
    }

    /**
     * @return array<string,string>|null
     */
    private function match(string $pattern, string $path): ?array
    {
        if ($pattern === $path) {
            return [];
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (!preg_match($regex, $path, $matches)) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    private function run(callable|array $callback, Request $request, array $params): mixed
    {
        if (is_array($callback)) {
            [$class, $method] = $callback;
            $controller = new $class();
            return $controller->$method($request, $params);
        }

        return $callback($request, $params);
    }
}
