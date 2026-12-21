<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\NotFoundException;

/**
 * HTTP Router supporting GET/POST, parameters, route groups, named routes, and middleware.
 */
final class Router
{
    /** @var array<int, array<string, mixed>> */
    private array $routes = [];

    /** @var array<string, string> */
    private array $namedRoutes = [];

    /** @var array<int, array{prefix: string, middleware: array<int, string>}> */
    private array $groupStack = [];

    private string $basePath;

    public function __construct(string $basePath = '')
    {
        $this->basePath = rtrim($basePath, '/');
    }

    /**
     * @param callable|array{0: class-string, 1: string}|string $handler
     * @param array<int, string> $middleware
     */
    public function get(string $uri, $handler, ?string $name = null, array $middleware = []): self
    {
        return $this->add('GET', $uri, $handler, $name, $middleware);
    }

    /**
     * @param callable|array{0: class-string, 1: string}|string $handler
     * @param array<int, string> $middleware
     */
    public function post(string $uri, $handler, ?string $name = null, array $middleware = []): self
    {
        return $this->add('POST', $uri, $handler, $name, $middleware);
    }

    /**
     * @param array{prefix?: string, middleware?: array<int, string>} $attributes
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = [
            'prefix' => (string) ($attributes['prefix'] ?? ''),
            'middleware' => $attributes['middleware'] ?? [],
        ];

        $callback($this);

        array_pop($this->groupStack);
    }

    /**
     * @param callable|array{0: class-string, 1: string}|string $handler
     * @param array<int, string> $middleware
     */
    public function add(string $method, string $uri, $handler, ?string $name = null, array $middleware = []): self
    {
        $prefix = '';
        $groupMiddleware = [];

        foreach ($this->groupStack as $group) {
            if ($group['prefix'] !== '') {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware']);
        }

        $fullUri = '/' . trim($prefix . '/' . trim($uri, '/'), '/');
        if ($fullUri === '//') {
            $fullUri = '/';
        }

        $route = [
            'method' => strtoupper($method),
            'uri' => $fullUri,
            'pattern' => $this->compilePattern($fullUri),
            'handler' => $handler,
            'name' => $name,
            'middleware' => array_values(array_unique(array_merge($groupMiddleware, $middleware))),
        ];

        $this->routes[] = $route;

        if ($name !== null && $name !== '') {
            $this->namedRoutes[$name] = $fullUri;
        }

        return $this;
    }

    /**
     * @param array<string, string|int> $params
     */
    public function route(string $name, array $params = [], bool $includeBasePath = true): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \InvalidArgumentException("Named route not found: {$name}");
        }

        $uri = $this->namedRoutes[$name];
        foreach ($params as $key => $value) {
            $uri = str_replace('{' . $key . '}', rawurlencode((string) $value), $uri);
        }

        if ($includeBasePath && $this->basePath !== '') {
            return $this->basePath . ($uri === '/' ? '/' : $uri);
        }

        return $uri;
    }

    /**
     * @return array{route: array<string, mixed>, params: array<string, string>}
     */
    public function match(Request $request): array
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = rawurldecode($value);
                    }
                }
                return ['route' => $route, 'params' => $params];
            }
        }

        throw new NotFoundException('Route not found.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->routes;
    }

    public function hasNamedRoute(string $name): bool
    {
        return isset($this->namedRoutes[$name]);
    }

    private function compilePattern(string $uri): string
    {
        if ($uri === '/') {
            return '#^/$#';
        }

        $escaped = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m): string {
            return '(?P<' . $m[1] . '>[a-zA-Z0-9._-]+)';
        }, $uri);

        return '#^' . $escaped . '$#';
    }
}
