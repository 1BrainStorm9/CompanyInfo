<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Dto;

final readonly class CompanyDto
{
    public function __construct(
        public string $inn,
        public string $ogrn,
        public string $fullName,
        public string $status,
        public ?string $legalAddress,
    ) {}
}
