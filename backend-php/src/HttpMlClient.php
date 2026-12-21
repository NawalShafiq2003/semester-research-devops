<?php
declare(strict_types=1);

namespace App;

/** Calls the Flask reference microservice (ml-service) over the Docker network. */
final class HttpMlClient implements MlClient
{
    public function __construct(private readonly string $baseUrl, private readonly int $timeout = 10)
    {
    }

    public function predict(array $features): array
    {
        return $this->call('POST', '/predict', $features);
    }

    public function modelInfo(): array
    {
        return $this->call('GET', '/health', null);
    }

    /**
     * @param array<string,mixed>|null $payload
     * @return array<string,mixed>
     */
    private function call(string $method, string $path, ?array $payload): array
    {
        $opts = ['http' => [
            'method' => $method, 'timeout' => $this->timeout, 'ignore_errors' => true,
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content' => $payload === null ? '' : json_encode($payload),
        ]];
        $raw = @file_get_contents(rtrim($this->baseUrl, '/') . $path, false, stream_context_create($opts));
        if ($raw === false) {
            throw new HttpException(502, 'ML service unreachable');
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || isset($data['error'])) {  // Flask returns {error, detail} on 400
            throw new HttpException(502, 'ML service error', ['upstream' => $data]);
        }
        return $data;
    }
}
