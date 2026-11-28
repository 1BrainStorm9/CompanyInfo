<?php

declare(strict_types=1);

namespace CompanyInfo\Presentation;

use CompanyInfo\Application\CompanyDto;
use CompanyInfo\Application\CompanyService;
use CompanyInfo\Domain\Inn;

final class CompanyController {

    public function __construct(private CompanyService $companyService, ){}
    
    public function findByInn(Inn $inn): ?CompanyDto {
        return $this->companyService->findByInn($inn);
    }

}