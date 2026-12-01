<?php

declare(strict_types=1);

namespace CompanyInfo\Presentation\Http;

final class Router
{
    /** @var list<array{string, string, callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = preg_replace('#\{(\w+)}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        $this->routes[] = [strtoupper($method), $regex, $handler];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $path = $request->path();

        $allowed = [];

        foreach ($this->routes as [$routeMethod, $regex, $handler]) {
            if (preg_match($regex, $path, $matches) !== 1) {
                continue;
            }

            if ($routeMethod !== $method) {
                $allowed[] = $routeMethod;
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return $handler($request, ...$params);
        }

        if ($allowed !== []) {
            return Response::json(['error' => 'Method not allowed'], 405)
                ->withHeader('Allow', implode(', ', array_unique($allowed)));
        }

        return Response::json(['error' => 'Route not found'], 404);
    }
}
