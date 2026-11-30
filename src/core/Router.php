<?php
declare(strict_types=1);

namespace App\Core;

use Closure;
use RuntimeException;

/**
 * Small path router with named parameters, good enough for SEO URLs such as
 * /blog/how-to-build-a-game and for the unpredictable admin entry point.
 */
final class Router
{
    /** @var list<array{method: string, regex: string, params: list<string>, handler: Closure}> */
    private array $routes = [];

    /** @var Closure(string $path): void */
    private Closure $notFoundHandler;

    public function __construct(?Closure $notFoundHandler = null)
    {
        $this->notFoundHandler = $notFoundHandler ?? static function (string $path): void {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo "404 Not Found\n";
        };
    }

    public function get(string $path, Closure $handler): self
    {
        return $this->add('GET', $path, $handler);
    }

    public function post(string $path, Closure $handler): self
    {
        return $this->add('POST', $path, $handler);
    }

    public function add(string $method, string $path, Closure $handler): self
    {
        $method = strtoupper($method);

        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new RuntimeException('Unsupported HTTP method: ' . $method);
        }

        $normalized = $this->normalizePath($path);
        $params     = [];
        $quoted     = preg_quote($normalized, '#');

        $regex = preg_replace_callback(
            '/\\\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\\\}/',
            static function (array $matches) use (&$params): string {
                $params[] = $matches[1];

                return '(?P<' . $matches[1] . '>[^/]+)';
            },
            $quoted
        );

        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#u',
            'params'  => $params,
            'handler' => $handler,
        ];

        return $this;
    }

    public function setNotFound(Closure $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    /**
     * @param array<string, mixed> $defaults
     */
    public function dispatch(string $method, string $uri, array $defaults = []): void
    {
        $method = strtoupper($method) === 'HEAD' ? 'GET' : strtoupper($method);
        $path   = $this->normalizePath(parse_url($uri, PHP_URL_PATH) ?: '/');

        $allowed = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }

            $params = [];

            foreach ($route['params'] as $name) {
                $params[$name] = rawurldecode((string) ($matches[$name] ?? ''));
            }

            ($route['handler'])($params + $defaults);

            return;
        }

        if ($allowed !== []) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowed)));
            header('Content-Type: text/plain; charset=utf-8');
            echo "405 Method Not Allowed\n";

            return;
        }

        ($this->notFoundHandler)($path);
    }

    public function normalizePath(string $path): string
    {
        $path = '/' . ltrim(trim($path), '/');
        $path = preg_replace('#/+#', '/', $path) ?: '/';

        if ($path !== '/' ) {
            $path = rtrim($path, '/');
        }

        return $path === '' ? '/' : $path;
    }
}