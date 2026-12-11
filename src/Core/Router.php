<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

/**
 * Maps "METHOD /path/{param}" to a handler. Parameters match one path segment.
 */
final class Router
{
    /** @var list<array{method: string, regex: string, params: list<string>, handler: Closure}> */
    private array $routes = [];

    public function get(string $pattern, Closure $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, Closure $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, Closure $handler): void
    {
        $params = [];
        $regex = '';
        $parts = preg_split('/(\{[a-zA-Z_][a-zA-Z0-9_]*\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/D', $part, $match)) {
                $params[] = $match[1];
                $regex .= '([^/]+)';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#D',
            'params' => $params,
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $methodAllowed = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $methodAllowed = true;
                continue;
            }
            $args = [];
            foreach ($route['params'] as $index => $name) {
                $args[$name] = $matches[$index + 1];
            }

            return ($route['handler'])($request, ...$args);
        }

        throw $methodAllowed ? new HttpException(405) : HttpException::notFound();
    }
}
