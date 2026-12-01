<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Dto;

final readonly class UserDto
{
    public function __construct(
        public int $id,
        public string $email,
        public string $passwordHash,
    ) {}
}
