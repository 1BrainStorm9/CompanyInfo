<?php

declare(strict_types=1);

use CompanyInfo\Presentation\CompanyController;
use CompanyInfo\Application\CompanyService;
use CompanyInfo\Infrastructure\Checko\CheckoProvider;

require dirname(__DIR__) . '/vendor/autoload.php';


$checkoProvider = new CheckoProvider();
$companyService = new CompanyService($checkoProvider);
$companyController = new CompanyController($companyService);