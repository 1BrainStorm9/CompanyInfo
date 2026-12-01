<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Auth;

use CompanyInfo\Application\Dto\UserDto;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?UserDto;

    /**
     * @throws EmailAlreadyTakenException
     */
    public function create(string $email, string $passwordHash, int $createdAt): UserDto;
}
