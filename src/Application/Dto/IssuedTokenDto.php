<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Dto;

final readonly class IssuedTokenDto
{
    public function __construct(
        public string $token,
        public int $expiresAt,
    ) {}
}
