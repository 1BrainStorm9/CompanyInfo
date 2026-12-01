<?php

declare(strict_types=1);

namespace CompanyInfo\Domain;

interface CompanyIdentifierInterface
{
    public function isIndividual(): bool;

    /** @return array{inn: string}|array{ogrn: string} */
    public function toQuery(): array;
}
