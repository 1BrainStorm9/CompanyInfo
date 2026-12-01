<?php

declare(strict_types=1);

use CompanyInfo\Infrastructure\Config\EnvLoader;

require dirname(__DIR__) . '/vendor/autoload.php';

EnvLoader::load(dirname(__DIR__) . '/.env');

$app = require dirname(__DIR__) . '/config/app.php';
$app->run();
