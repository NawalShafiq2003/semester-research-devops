<?php
declare(strict_types=1);

namespace App;

final class Cors
{
    /** @param list<string> $allowedOrigins use ['*'] to allow any origin (dev only) */
    public function __construct(private readonly array $allowedOrigins)
    {
    }

    public static function fromEnv(string $csv): self
    {
        return new self(array_values(array_filter(array_map('trim', explode(',', $csv)))));
    }

    /** @return array<string,string> headers to send for the given Origin (empty when not allowed) */
    public function headersFor(?string $origin): array
    {
        if ($origin === null || $origin === '') {
            return [];
        }
        $allowed = in_array('*', $this->allowedOrigins, true) || in_array($origin, $this->allowedOrigins, true);
        if (!$allowed) {
            return [];
        }
        return [
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
            'Access-Control-Max-Age' => '600',
            'Vary' => 'Origin',
        ];
    }
}
