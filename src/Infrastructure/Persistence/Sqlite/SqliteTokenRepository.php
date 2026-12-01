<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Persistence\Sqlite;

use CompanyInfo\Application\Auth\TokenRepositoryInterface;

final readonly class SqliteTokenRepository implements TokenRepositoryInterface
{
    public function __construct(private \PDO $pdo) {}

    public function save(int $userId, string $tokenHash, int $expiresAt, int $createdAt): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO api_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :token_hash, :expires_at, :created_at)',
        );

        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => $createdAt,
        ]);
    }

    public function findUserIdByValidToken(string $tokenHash, int $now): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id FROM api_tokens WHERE token_hash = :token_hash AND expires_at > :now',
        );
        $stmt->execute(['token_hash' => $tokenHash, 'now' => $now]);

        $userId = $stmt->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }
}
