<?php

declare(strict_types=1);

namespace Unit\Presentation;

use CompanyInfo\Application\CompanyProviderInterface;
use CompanyInfo\Application\CompanyService;
use CompanyInfo\Application\Dto\CompanyDto;
use CompanyInfo\Domain\Ogrn;
use CompanyInfo\Presentation\CompanyController;
use CompanyInfo\Presentation\Http\Request;
use PHPUnit\Framework\TestCase;

final class CompanyControllerTest extends TestCase
{
    public function testReturnsCompany(): void
    {
        $company = new CompanyDto(
            inn: '7707083893',
            ogrn: '1237700000010',
            fullName: 'Test Company',
            status: 'Active',
            legalAddress: '1 Test Street',
        );
        $provider = $this->createStub(CompanyProviderInterface::class);
        $provider->method('findCompanyByIdentifier')->willReturn($company);
        $controller = new CompanyController(new CompanyService($provider));

        $response = $controller->findCompany($this->request(), '7707083893');

        self::assertSame(200, $response->statusCode());
        self::assertSame([
            'name' => 'Test Company',
            'inn' => '7707083893',
            'ogrn' => '1237700000010',
            'status' => 'Active',
            'legalAddress' => '1 Test Street',
        ], $response->body());
    }

    public function testRejectsInvalidInn(): void
    {
        $provider = $this->createMock(CompanyProviderInterface::class);
        $provider->expects(self::never())->method('findCompanyByIdentifier');
        $controller = new CompanyController(new CompanyService($provider));

        $response = $controller->findCompany($this->request(), 'abc');

        self::assertSame(400, $response->statusCode());
        self::assertSame(['error' => 'Invalid INN or OGRN'], $response->body());
    }

    public function testFindsCompanyByOgrn(): void
    {
        $company = new CompanyDto(
            inn: '7707083893',
            ogrn: '1027700132195',
            fullName: 'Test Company',
            status: 'Active',
            legalAddress: null,
        );
        $provider = $this->createMock(CompanyProviderInterface::class);
        $provider->expects(self::once())
            ->method('findCompanyByIdentifier')
            ->with(self::callback(static fn($id) => $id instanceof Ogrn && $id->ogrn === '1027700132195'))
            ->willReturn($company);
        $controller = new CompanyController(new CompanyService($provider));

        $response = $controller->findCompany($this->request(), '1027700132195');

        self::assertSame(200, $response->statusCode());
        self::assertSame('1027700132195', $response->body()['ogrn']);
    }

    public function testRejectsInvalidOgrnChecksum(): void
    {
        $provider = $this->createMock(CompanyProviderInterface::class);
        $provider->expects(self::never())->method('findCompanyByIdentifier');
        $controller = new CompanyController(new CompanyService($provider));

        $response = $controller->findCompany($this->request(), '1027700132196');

        self::assertSame(400, $response->statusCode());
    }

    public function testReturnsNotFound(): void
    {
        $provider = $this->createStub(CompanyProviderInterface::class);
        $provider->method('findCompanyByIdentifier')->willReturn(null);
        $controller = new CompanyController(new CompanyService($provider));

        $response = $controller->findCompany($this->request(), '7700000070');

        self::assertSame(404, $response->statusCode());
        self::assertSame(['error' => 'Company not found'], $response->body());
    }

    private function request(): Request
    {
        return Request::fromServer(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/']);
    }
}
