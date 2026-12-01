<?php

declare(strict_types=1);

use CompanyInfo\Presentation\AuthController;
use CompanyInfo\Presentation\CompanyController;
use CompanyInfo\Presentation\Http\Router;

return static function (Router $router, array $container): void {
    $auth = $container[AuthController::class];
    $companies = $container[CompanyController::class];

    $router->add('POST', '/auth/register', $auth->register(...));
    $router->add('POST', '/auth/login', $auth->login(...));

    $router->add('GET', '/companies/{rawId}', $companies->findCompany(...));
    $router->add('GET', '/finances/{rawId}', $companies->findFinances(...));
};
