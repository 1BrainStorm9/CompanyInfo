<?php

declare(strict_types=1);

namespace CompanyInfo\Application;

use CompanyInfo\Domain\Inn;

final class CompanyService {

    public function __construct(private CompanyProviderInterface $companyProvider){}

    public function findByInn(Inn $inn): ?CompanyDto {
        return $this->companyProvider->findByInn($inn);
    }
}