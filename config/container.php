<?php

declare(strict_types=1);

use CompanyInfo\Application\Auth\AuthService;
use CompanyInfo\Application\CompanyService;
use CompanyInfo\Infrastructure\Checko\CheckoClient;
use CompanyInfo\Infrastructure\Checko\CheckoProvider;
use CompanyInfo\Infrastructure\Http\CurlHttpClient;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteConnection;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteTokenRepository;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteUserRepository;
use CompanyInfo\Presentation\AuthController;
use CompanyInfo\Presentation\CompanyController;

$apiKey = getenv('CHECKO_API_KEY');
if ($apiKey === false || $apiKey === '') {
    throw new RuntimeException('CHECKO_API_KEY is not set');
}

$dbPath = getenv('DB_PATH') ?: 'var/database.sqlite';
if (!str_starts_with($dbPath, '/') && !preg_match('#^[A-Za-z]:[\\\\/]#', $dbPath) && $dbPath !== ':memory:') {
    $dbPath = dirname(__DIR__) . '/' . $dbPath;
}

$tokenTtl = (int) (getenv('TOKEN_TTL') ?: 86400);

$pdo = SqliteConnection::create($dbPath);

$authService = new AuthService(new SqliteUserRepository($pdo), new SqliteTokenRepository($pdo), $tokenTtl);

$companyProvider = new CheckoProvider(new CheckoClient(new CurlHttpClient(), $apiKey));
$companyService = new CompanyService($companyProvider);

return [
    AuthService::class => $authService,
    AuthController::class => new AuthController($authService),
    CompanyController::class => new CompanyController($companyService),
];
