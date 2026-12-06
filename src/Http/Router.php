<?php

declare(strict_types=1);

namespace CareKar\Http;

/**
 * Minimal router. Patterns use {name} placeholders; {id} matches digits, anything else
 * matches a single path segment. Each route may carry middleware names (see App::runMiddleware).
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: callable, middleware: list<string>}> */
    private array $routes = [];

    /** @param list<string> $middleware */
    public function get(string $pattern, callable $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    /** @param list<string> $middleware */
    public function post(string $pattern, callable $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    /** @param list<string> $middleware */
    public function add(string $method, string $pattern, callable $handler, array $middleware = []): void
    {
        $regex = preg_replace_callback(
            '/\{(\w+)\}/',
            static fn (array $m): string => $m[1] === 'id' ? '(?P<id>\d+)' : '(?P<' . $m[1] . '>[^/]+)',
            rtrim($pattern, '/') ?: '/',
        );

        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    /**
     * @return array{status: 'found', handler: callable, middleware: list<string>, params: array<string, string>}
     *        |array{status: 'not_found'}
     *        |array{status: 'method_not_allowed', allowed: list<string>}
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        $lookup = $method === 'HEAD' ? 'GET' : $method;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $lookup) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return ['status' => 'found', 'handler' => $route['handler'], 'middleware' => $route['middleware'], 'params' => $params];
        }

        return $allowed === [] ? ['status' => 'not_found'] : ['status' => 'method_not_allowed', 'allowed' => array_values(array_unique($allowed))];
    }
}
