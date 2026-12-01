<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Dto;

final readonly class BoNalogDto
{
    /**
     * @param array<int, string> $reportUrls год => ссылка на PDF с подписью ФНС
     */
    public function __construct(
        public int $id,
        public array $reportUrls,
    ) {}
}
