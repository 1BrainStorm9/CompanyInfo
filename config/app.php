<?php

declare(strict_types=1);

use CompanyInfo\App;
use CompanyInfo\Application\Auth\AuthService;
use CompanyInfo\Presentation\Http\Router;

$container = require __DIR__ . '/container.php';

$router = new Router();
(require __DIR__ . '/routes.php')($router, $container);

return new App($router, $container[AuthService::class]);
