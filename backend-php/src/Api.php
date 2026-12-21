<?php
declare(strict_types=1);

namespace App;

use PDO;

/** Wires routes to handlers. */
final class Api
{
    public function __construct(
        private readonly PDO $db,
        private readonly MlClient $ml,
        private readonly RecordRepository $records,
        private readonly ?MlClient $reference = null,
    ) {
    }

    public function router(): Router
    {
        $auth = new AuthService($this->db);
        $r = new Router();

        $r->add('GET', '/api/health', fn () => [200, ['status' => 'ok', 'service' => 'backend-php', 'time' => gmdate('c')]]);

        $r->add('POST', '/api/register', function (Request $q) use ($auth) {
            $user = $auth->register((string) ($q->body['name'] ?? ''), (string) ($q->body['email'] ?? ''), (string) ($q->body['password'] ?? ''));
            return [201, ['user' => $user, 'token' => $auth->issueToken($user['id'])]];
        });

        $r->add('POST', '/api/login', function (Request $q) use ($auth) {
            $user = $auth->verify((string) ($q->body['email'] ?? ''), (string) ($q->body['password'] ?? ''));
            return [200, ['user' => $user, 'token' => $auth->issueToken($user['id'])]];
        });

        $r->add('GET', '/api/me', fn (Request $q) => [200, ['user' => $auth->authenticate($q->bearer)]]);

        $r->add('GET', '/api/records', fn (Request $q) => [200, $this->records->paginate(
            (int) ($q->query['page'] ?? 1),
            (int) ($q->query['limit'] ?? 10)
        )]);

        $r->add('GET', '/api/records/(?<id>\d+)', function (Request $q, array $p) {
            $row = $this->records->find((int) $p['id']);
            if ($row === null) {
                throw new HttpException(404, 'Record not found');
            }
            return [200, ['record' => $row]];
        });

        $r->add('GET', '/api/model-info', fn () => [200, $this->ml->modelInfo()]);

        $r->add('POST', '/api/predict', function (Request $q) use ($auth) {
            $user = $auth->authenticate($q->bearer);
            $v = Validator::prediction($q->body);
            if ($v['errors'] !== []) {
                throw new HttpException(422, 'Validation failed', ['details' => $v['errors']]);
            }
            $result = $this->ml->predict($v['clean']);
            $this->db->prepare('INSERT INTO predictions (user_id, input, result) VALUES (?, ?, ?)')
                ->execute([$user['id'], json_encode($v['clean']), json_encode($result)]);
            return [200, ['id' => (int) $this->db->lastInsertId(), 'input' => $v['clean'], 'prediction' => $result]];
        });

        // Python/Flask reference model (parity check against the native PHP engine)
        $r->add('POST', '/api/predict/reference', function (Request $q) use ($auth) {
            $auth->authenticate($q->bearer);
            if ($this->reference === null) {
                throw new HttpException(501, 'Reference engine not configured');
            }
            $v = Validator::prediction($q->body);
            if ($v['errors'] !== []) {
                throw new HttpException(422, 'Validation failed', ['details' => $v['errors']]);
            }
            return [200, ['prediction' => $this->reference->predict($v['clean'])]];
        });

        $r->add('GET', '/api/predictions', function (Request $q) use ($auth) {
            $user = $auth->authenticate($q->bearer);
            $st = $this->db->prepare('SELECT id, input, result, created_at FROM predictions WHERE user_id = ? ORDER BY id DESC LIMIT 50');
            $st->execute([$user['id']]);
            $items = array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'input' => json_decode((string) $row['input'], true),
                'prediction' => json_decode((string) $row['result'], true),
                'created_at' => $row['created_at'],
            ], $st->fetchAll());
            return [200, ['items' => $items]];
        });

        return $r;
    }
}
