<?php
declare(strict_types=1);

namespace App;

final class Router
{
    /** @var list<array{string,string,callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [$method, '#^' . $pattern . '$#', $handler];
    }

    /**
     * @return array{int, array<string,mixed>}
     */
    public function dispatch(Request $request): array
    {
        $pathMatched = false;
        foreach ($this->routes as [$method, $regex, $handler]) {
            if (preg_match($regex, $request->path, $m) !== 1) {
                continue;
            }
            $pathMatched = true;
            if ($method !== $request->method) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            try {
                /** @var array{int, array<string,mixed>} $result */
                $result = $handler($request, $params);
                return $result;
            } catch (HttpException $e) {
                return [$e->status, ['error' => $e->getMessage()] + $e->extra];
            }
        }
        return $pathMatched ? [405, ['error' => 'Method not allowed']] : [404, ['error' => 'Not found']];
    }
}
