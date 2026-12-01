<?php

declare(strict_types=1);

namespace Unit\Infrastructure\Checko;

use CompanyInfo\Application\CompanyProviderException;
use CompanyInfo\Infrastructure\Checko\CheckoClient;
use CompanyInfo\Infrastructure\Http\HttpClientInterface;
use CompanyInfo\Infrastructure\Http\HttpException;
use PHPUnit\Framework\TestCase;

final class CheckoClientTest extends TestCase
{
    public function testWrapsNetworkError(): void
    {
        $http = $this->createStub(HttpClientInterface::class);
        $http->method('get')->willThrowException(new HttpException('timeout'));

        $this->expectException(CompanyProviderException::class);

        (new CheckoClient($http, 'k'))->get('/company', ['inn' => '7707083893']);
    }

    public function testThrowsOnInvalidJson(): void
    {
        $http = $this->createStub(HttpClientInterface::class);
        $http->method('get')->willReturn(new \CompanyInfo\Infrastructure\Http\HttpResponse(200, 'not json'));

        $this->expectException(CompanyProviderException::class);

        (new CheckoClient($http, 'k'))->get('/company', ['inn' => '7707083893']);
    }
}
