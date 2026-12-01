<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Dto;

final readonly class FinancesDto
{
    /**
     * @param array<int, array<int, int>> $statements год => [код строки => сумма, руб.]
     */
    public function __construct(
        public CompanyDto $company,
        public array $statements,
        public ?BoNalogDto $boNalog,
    ) {}
}
