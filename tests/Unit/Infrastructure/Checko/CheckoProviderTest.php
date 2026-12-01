<?php

declare(strict_types=1);

namespace Unit\Infrastructure\Checko;

use CompanyInfo\Application\CompanyProviderException;
use CompanyInfo\Domain\Inn;
use CompanyInfo\Domain\Ogrn;
use CompanyInfo\Infrastructure\Checko\CheckoClient;
use CompanyInfo\Infrastructure\Checko\CheckoProvider;
use CompanyInfo\Infrastructure\Http\HttpClientInterface;
use CompanyInfo\Infrastructure\Http\HttpResponse;
use PHPUnit\Framework\TestCase;

final class CheckoProviderTest extends TestCase
{
    private function provider(int $status, string $body, ?string &$url = null): CheckoProvider
    {
        $http = new class ($status, $body, $url) implements HttpClientInterface {
            public function __construct(private int $status, private string $body, private ?string &$url) {}

            public function get(string $url, array $headers = []): HttpResponse
            {
                $this->url = $url;

                return new HttpResponse($this->status, $this->body);
            }
        };

        return new CheckoProvider(new CheckoClient($http, 'k'));
    }

    public function testMapsLegalEntity(): void
    {
        $body = json_encode([
            'data' => [
                'ИНН' => '7707083893',
                'ОГРН' => '1027700132195',
                'НаимПолн' => 'ПАО «Сбербанк»',
                'Статус' => ['Наим' => 'Действует'],
                'ЮрАдрес' => ['АдресРФ' => 'г. Москва'],
            ],
            'meta' => ['status' => 'ok'],
        ], JSON_UNESCAPED_UNICODE);

        $company = $this->provider(200, $body, $url)->findCompanyByIdentifier(new Inn('7707083893'));

        self::assertStringContainsString('/company?', $url);
        self::assertSame('1027700132195', $company->ogrn);
        self::assertSame('ПАО «Сбербанк»', $company->fullName);
        self::assertSame('Действует', $company->status);
        self::assertSame('г. Москва', $company->legalAddress);
    }

    public function testRequestsEntrepreneurByOgrn(): void
    {
        $body = json_encode([
            'data' => [
                'ИНН' => '500100732259',
                'ОГРНИП' => '304500116000157',
                'ФИО' => 'Иванов Иван Иванович',
                'Статус' => ['Наим' => 'Действует'],
            ],
            'meta' => ['status' => 'ok'],
        ], JSON_UNESCAPED_UNICODE);

        $company = $this->provider(200, $body, $url)->findCompanyByIdentifier(new Ogrn('304500116000157'));

        self::assertStringContainsString('/entrepreneur?', $url);
        self::assertStringContainsString('ogrn=304500116000157', $url);
        self::assertSame('500100732259', $company->inn);
        self::assertSame('Иванов Иван Иванович', $company->fullName);
    }

    public function testRequestsCompanyByOgrn(): void
    {
        $body = '{"data":{"ИНН":"7707083893","ОГРН":"1027700132195","НаимПолн":"Test"},"meta":{"status":"ok"}}';

        $this->provider(200, $body, $url)->findCompanyByIdentifier(new Ogrn('1027700132195'));

        self::assertStringContainsString('/company?', $url);
        self::assertStringContainsString('ogrn=1027700132195', $url);
    }

    public function testReturnsNullOn404(): void
    {
        self::assertNull($this->provider(404, '{}')->findCompanyByIdentifier(new Inn('7707083893')));
    }

    public function testReturnsNullOnEmptyData(): void
    {
        $body = '{"data":[],"meta":{"status":"ok"}}';

        self::assertNull($this->provider(200, $body)->findCompanyByIdentifier(new Inn('7707083893')));
    }

    public function testThrowsOnApiError(): void
    {
        $this->expectException(CompanyProviderException::class);

        $this->provider(500, '{"meta":{"status":"error","message":"boom"}}')->findCompanyByIdentifier(new Inn('7707083893'));
    }

    public function testMapsFinances(): void
    {
        $body = json_encode([
            'company' => [
                'ОГРН' => '1027700198767',
                'ИНН' => '7707049388',
                'НаимПолн' => 'ПАО "РОСТЕЛЕКОМ"',
                'Статус' => 'Действует',
                'ЮрАдрес' => 'г. Санкт-Петербург',
            ],
            'data' => ['2021' => ['2110' => 350588729000]],
            'bo.nalog.ru' => ['ID' => 7136551, 'Отчет' => ['2021' => 'https://bo.nalog.gov.ru/download/bfo/pdf/40962744']],
            'meta' => ['status' => 'ok'],
        ], JSON_UNESCAPED_UNICODE);

        $finances = $this->provider(200, $body, $url)->findFinancesByIdentifier(new Inn('7707049388'));

        self::assertStringContainsString('/finances?', $url);
        self::assertStringContainsString('inn=7707049388', $url);
        self::assertSame('1027700198767', $finances->company->ogrn);
        self::assertSame('Действует', $finances->company->status);
        self::assertSame(350588729000, $finances->statements[2021][2110]);
        self::assertSame(7136551, $finances->boNalog?->id);
    }

    public function testRequestsFinancesByOgrn(): void
    {
        $body = '{"company":{"ОГРН":"1027700198767","ИНН":"7707049388","НаимСокр":"РОСТЕЛЕКОМ"},"data":{"2021":{"2110":1}},"meta":{"status":"ok"}}';

        $finances = $this->provider(200, $body, $url)->findFinancesByIdentifier(new Ogrn('1027700198767'));

        self::assertStringContainsString('ogrn=1027700198767', $url);
        self::assertNull($finances->boNalog);
    }

    public function testFinancesReturnsNullOn404(): void
    {
        self::assertNull($this->provider(404, '{}')->findFinancesByIdentifier(new Inn('7707049388')));
    }

    public function testFinancesReturnsNullOnEmptyData(): void
    {
        $body = '{"company":{"ОГРН":"1027700198767","ИНН":"7707049388","НаимСокр":"X"},"data":[],"meta":{"status":"ok"}}';

        self::assertNull($this->provider(200, $body)->findFinancesByIdentifier(new Inn('7707049388')));
    }

    public function testFinancesThrowsOnApiError(): void
    {
        $this->expectException(CompanyProviderException::class);

        $this->provider(500, '{"meta":{"status":"error","message":"boom"}}')->findFinancesByIdentifier(new Inn('7707049388'));
    }
}
