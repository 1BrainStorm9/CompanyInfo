<?php

declare(strict_types=1);

namespace CompanyInfo\Application;

use CompanyInfo\Domain\Inn;

interface CompanyProviderInterface {

    public function findByInn(Inn $inn): ?CompanyDto; 
}