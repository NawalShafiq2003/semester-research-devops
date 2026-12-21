<?php
declare(strict_types=1);

namespace App;

use PDO;

final class AuthService
{
    public function __construct(private readonly PDO $db)
    {
    }

    /** @return array{id:int,name:string,email:string} */
    public function register(string $name, string $email, string $password): array
    {
        $errors = Validator::registration($name, $email, $password);
        if ($errors !== []) {
            throw new HttpException(422, 'Validation failed', ['details' => $errors]);
        }
        $exists = $this->db->prepare('SELECT 1 FROM users WHERE email = ?');
        $exists->execute([strtolower($email)]);
        if ($exists->fetchColumn() !== false) {
            throw new HttpException(409, 'Email already registered');
        }
        $this->db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')
            ->execute([$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
        return ['id' => (int) $this->db->lastInsertId(), 'name' => $name, 'email' => strtolower($email)];
    }

    /** @return array{id:int,name:string,email:string} */
    public function verify(string $email, string $password): array
    {
        $st = $this->db->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
        $st->execute([strtolower($email)]);
        $row = $st->fetch();
        if (!is_array($row) || !password_verify($password, (string) $row['password_hash'])) {
            throw new HttpException(401, 'Invalid credentials');
        }
        return ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'email' => (string) $row['email']];
    }

    public function issueToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->prepare('INSERT INTO tokens (token_hash, user_id) VALUES (?, ?)')
            ->execute([hash('sha256', $token), $userId]);
        return $token;
    }

    /** @return array{id:int,name:string,email:string} */
    public function authenticate(?string $token): array
    {
        if ($token === null) {
            throw new HttpException(401, 'Missing bearer token');
        }
        $st = $this->db->prepare('SELECT u.id, u.name, u.email FROM tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ?');
        $st->execute([hash('sha256', $token)]);
        $row = $st->fetch();
        if (!is_array($row)) {
            throw new HttpException(401, 'Invalid token');
        }
        return ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'email' => (string) $row['email']];
    }
}
