<?php
declare(strict_types=1);

namespace Tests;

use App\Api;
use App\Database;
use App\RecordRepository;
use App\Request;
use PHPUnit\Framework\TestCase;

final class ApiTest extends TestCase
{
    private Api $api;

    protected function setUp(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'cov');
        file_put_contents($csv, "Elevation,Cover_Type\n3000,1\n2500,3\n");
        $this->api = new Api(Database::connect(':memory:'), new FakeMlClient(), new RecordRepository((string) $csv), new FakeMlClient());
    }

    /** @param array<string,mixed> $body @return array{int, array<string,mixed>} */
    private function call(string $method, string $path, array $body = [], ?string $token = null, array $query = []): array
    {
        return $this->api->router()->dispatch(new Request($method, $path, $body, $query, $token));
    }

    /** @return array<string,int> */
    private function features(): array
    {
        return ['Elevation' => 2411, 'Aspect' => 350, 'Slope' => 22, 'Horizontal_Distance_To_Hydrology' => 201,
            'Vertical_Distance_To_Hydrology' => 96, 'Horizontal_Distance_To_Roadways' => 297, 'Hillshade_9am' => 174,
            'Hillshade_Noon' => 197, 'Hillshade_3pm' => 157, 'Horizontal_Distance_To_Fire_Points' => 201,
            'Wilderness_Area' => 4, 'Soil_Type' => 10];
    }

    public function testHealth(): void
    {
        [$status, $body] = $this->call('GET', '/api/health');
        $this->assertSame(200, $status);
        $this->assertSame('ok', $body['status']);
    }

    public function testRegisterLoginAndDuplicate(): void
    {
        $payload = ['name' => 'Nawal', 'email' => 'n@example.com', 'password' => 'secret123'];
        [$s, $b] = $this->call('POST', '/api/register', $payload);
        $this->assertSame(201, $s);
        $this->assertNotEmpty($b['token']);
        [$s] = $this->call('POST', '/api/register', $payload);
        $this->assertSame(409, $s);
        [$s, $b] = $this->call('POST', '/api/login', $payload);
        $this->assertSame(200, $s);
        $this->assertArrayHasKey('token', $b);
        [$s] = $this->call('POST', '/api/login', ['email' => 'n@example.com', 'password' => 'wrongpass']);
        $this->assertSame(401, $s);
    }

    public function testRegisterValidation(): void
    {
        [$s, $b] = $this->call('POST', '/api/register', ['name' => '', 'email' => 'bad', 'password' => 'x']);
        $this->assertSame(422, $s);
        $this->assertCount(3, $b['details']);
    }

    public function testRecordsListAndDetail(): void
    {
        [, $b] = $this->call('GET', '/api/records', [], null, ['limit' => '1']);
        $this->assertSame(2, $b['total']);
        $this->assertCount(1, $b['items']);
        [$s, $b] = $this->call('GET', '/api/records/2');
        $this->assertSame(200, $s);
        $this->assertSame(2500, $b['record']['Elevation']);
        [$s] = $this->call('GET', '/api/records/99');
        $this->assertSame(404, $s);
    }

    public function testPredictRequiresAuth(): void
    {
        [$s] = $this->call('POST', '/api/predict', $this->features());
        $this->assertSame(401, $s);
    }

    public function testPredictFlowStoresHistory(): void
    {
        [, $b] = $this->call('POST', '/api/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret123']);
        $token = (string) $b['token'];
        [$s, $b] = $this->call('POST', '/api/predict', $this->features(), $token);
        $this->assertSame(200, $s);
        $this->assertSame('Lodgepole Pine', $b['prediction']['label']);
        [$s] = $this->call('POST', '/api/predict/reference', $this->features(), $token);
        $this->assertSame(200, $s);
        [$s, $b] = $this->call('GET', '/api/predictions', [], $token);
        $this->assertSame(200, $s);
        $this->assertCount(1, $b['items']);
    }

    public function testPredictRejectsOutOfRange(): void
    {
        [, $b] = $this->call('POST', '/api/register', ['name' => 'A', 'email' => 'b@example.com', 'password' => 'secret123']);
        $f = $this->features();
        $f['Slope'] = 500;
        [$s, $b] = $this->call('POST', '/api/predict', $f, (string) $b['token']);
        $this->assertSame(422, $s);
        $this->assertContains('Slope must be between 0 and 66', $b['details']);
    }

    public function testUnknownRouteAndMethod(): void
    {
        [$s] = $this->call('GET', '/api/nope');
        $this->assertSame(404, $s);
        [$s] = $this->call('POST', '/api/health');
        $this->assertSame(405, $s);
    }
}
