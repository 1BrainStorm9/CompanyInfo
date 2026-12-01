<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Persistence\Sqlite;

use CompanyInfo\Application\Auth\EmailAlreadyTakenException;
use CompanyInfo\Application\Auth\UserRepositoryInterface;
use CompanyInfo\Application\Dto\UserDto;

final readonly class SqliteUserRepository implements UserRepositoryInterface
{
    public function __construct(private \PDO $pdo) {}

    public function findByEmail(string $email): ?UserDto
    {
        $stmt = $this->pdo->prepare('SELECT id, email, password_hash FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);

        /** @var array{id: int, email: string, password_hash: string}|false $row */
        $row = $stmt->fetch();

        return $row === false ? null : new UserDto((int) $row['id'], $row['email'], $row['password_hash']);
    }

    public function create(string $email, string $passwordHash, int $createdAt): UserDto
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, created_at) VALUES (:email, :hash, :created_at)',
        );

        try {
            $stmt->execute(['email' => $email, 'hash' => $passwordHash, 'created_at' => $createdAt]);
        } catch (\PDOException $e) {
            // UNIQUE(email): два одновременных register с одним email
            if ($e->getCode() === '23000') {
                throw new EmailAlreadyTakenException('Email is already registered', previous: $e);
            }
            throw $e;
        }

        return new UserDto((int) $this->pdo->lastInsertId(), $email, $passwordHash);
    }
}
