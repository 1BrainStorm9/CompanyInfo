<?php

declare(strict_types=1);

namespace CompanyInfo\Application;

use CompanyInfo\Application\Dto\CompanyDto;
use CompanyInfo\Application\Dto\FinancesDto;
use CompanyInfo\Domain\CompanyIdentifierInterface;

final class CompanyService
{
    public function __construct(private CompanyProviderInterface $companyProvider) {}

    public function findCompanyByIdentifier(CompanyIdentifierInterface $identifier): ?CompanyDto
    {
        return $this->companyProvider->findCompanyByIdentifier($identifier);
    }

    public function findFinancesByIdentifier(CompanyIdentifierInterface $identifier): ?FinancesDto
    {
        return $this->companyProvider->findFinancesByIdentifier($identifier);
    }
}
