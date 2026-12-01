<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Auth;

interface TokenRepositoryInterface
{
    public function save(int $userId, string $tokenHash, int $expiresAt, int $createdAt): void;

    /**
     * @return int|null id пользователя, если токен существует и не истёк к моменту $now
     */
    public function findUserIdByValidToken(string $tokenHash, int $now): ?int;
}
