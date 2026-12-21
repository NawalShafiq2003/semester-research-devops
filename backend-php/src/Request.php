<?php
declare(strict_types=1);

namespace App;

final class Request
{
    /**
     * @param array<string,mixed> $body
     * @param array<string,string> $query
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $body = [],
        public readonly array $query = [],
        public readonly ?string $bearer = null,
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $raw = file_get_contents('php://input') ?: '';
        $decoded = json_decode($raw, true);
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        $bearer = preg_match('/^Bearer\s+(\S+)$/i', $auth, $m) === 1 ? $m[1] : null;
        /** @var array<string,string> $query */
        $query = array_map('strval', $_GET);

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rtrim($path, '/') ?: '/',
            is_array($decoded) ? $decoded : [],
            $query,
            $bearer
        );
    }
}
