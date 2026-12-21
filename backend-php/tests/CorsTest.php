<?php
declare(strict_types=1);

namespace Tests;

use App\Cors;
use PHPUnit\Framework\TestCase;

final class CorsTest extends TestCase
{
    public function testAllowedOriginIsEchoed(): void
    {
        $h = Cors::fromEnv('http://localhost:3000, http://1.2.3.4:3000')->headersFor('http://1.2.3.4:3000');
        $this->assertSame('http://1.2.3.4:3000', $h['Access-Control-Allow-Origin']);
        $this->assertStringContainsString('Authorization', $h['Access-Control-Allow-Headers']);
    }

    public function testUnknownOriginGetsNoHeaders(): void
    {
        $this->assertSame([], Cors::fromEnv('http://localhost:3000')->headersFor('http://evil.example'));
        $this->assertSame([], Cors::fromEnv('*')->headersFor(null));
    }
}
