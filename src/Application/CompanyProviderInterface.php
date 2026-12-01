<?php

declare(strict_types=1);

namespace CompanyInfo\Application;

use CompanyInfo\Application\Dto\CompanyDto;
use CompanyInfo\Application\Dto\FinancesDto;
use CompanyInfo\Domain\CompanyIdentifierInterface;

interface CompanyProviderInterface
{
    public function findCompanyByIdentifier(CompanyIdentifierInterface $identifier): ?CompanyDto;

    public function findFinancesByIdentifier(CompanyIdentifierInterface $identifier): ?FinancesDto;
}
