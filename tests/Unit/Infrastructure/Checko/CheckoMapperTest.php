<?php

declare(strict_types=1);

namespace Unit\Infrastructure\Checko;

use CompanyInfo\Application\CompanyProviderException;
use CompanyInfo\Domain\Inn;
use CompanyInfo\Domain\Ogrn;
use CompanyInfo\Infrastructure\Checko\CheckoMapper;
use PHPUnit\Framework\TestCase;

final class CheckoMapperTest extends TestCase
{
    public function testMapsEntrepreneur(): void
    {
        $dto = (new CheckoMapper())->companyMap(new Inn('500100732259'), [
            'ИНН' => '500100732259',
            'ОГРНИП' => '304500116000157',
            'ФИО' => 'Иванов Иван Иванович',
            'НасПункт' => 'г Москва',
            'Статус' => ['Наим' => 'Действует'],
        ]);

        self::assertSame('500100732259', $dto->inn);
        self::assertSame('304500116000157', $dto->ogrn);
        self::assertSame('Иванов Иван Иванович', $dto->fullName);
        self::assertSame('Действует', $dto->status);
        self::assertSame('г Москва', $dto->legalAddress);
    }

    public function testMapsOrganization(): void
    {
        $dto = (new CheckoMapper())->companyMap(new Inn('7707083893'), [
            'ИНН' => '7707083893',
            'ОГРН' => '1027700132195',
            'НаимПолн' => 'ПАО СБЕРБАНК',
            'НаимСокр' => 'СБЕРБАНК',
            'Статус' => ['Наим' => 'Действует'],
            'ЮрАдрес' => ['АдресРФ' => 'г Москва, ул Вавилова, д 19'],
        ]);

        self::assertSame('7707083893', $dto->inn);
        self::assertSame('ПАО СБЕРБАНК', $dto->fullName);
        self::assertSame('г Москва, ул Вавилова, д 19', $dto->legalAddress);
    }

    public function testFallsBackToShortNameForOrganization(): void
    {
        $dto = (new CheckoMapper())->companyMap(new Inn('7707083893'), [
            'ИНН' => '7707083893',
            'ОГРН' => '1027700132195',
            'НаимСокр' => 'СБЕРБАНК',
        ]);

        self::assertSame('СБЕРБАНК', $dto->fullName);
    }

    public function testTakesInnFromPayloadWhenSearchedByOgrn(): void
    {
        $dto = (new CheckoMapper())->companyMap(new Ogrn('1027700132195'), [
            'ИНН' => '7707083893',
            'ОГРН' => '1027700132195',
            'НаимПолн' => 'ПАО СБЕРБАНК',
        ]);

        self::assertSame('7707083893', $dto->inn);
    }

    public function testUsesDefaultStatusWhenMissing(): void
    {
        $dto = (new CheckoMapper())->companyMap(new Inn('7707083893'), [
            'ИНН' => '7707083893',
            'ОГРН' => '1027700132195',
            'НаимПолн' => 'Test',
        ]);

        self::assertSame('Неизвестно', $dto->status);
        self::assertNull($dto->legalAddress);
    }

    public function testThrowsWhenRequiredFieldsMissing(): void
    {
        $this->expectException(CompanyProviderException::class);

        (new CheckoMapper())->companyMap(new Inn('7707083893'), ['ИНН' => '7707083893', 'НаимПолн' => 'Test']);
    }

    public function testThrowsWhenInnMissing(): void
    {
        $this->expectException(CompanyProviderException::class);

        (new CheckoMapper())->companyMap(new Inn('7707083893'), ['ОГРН' => '1027700132195', 'НаимПолн' => 'Test']);
    }

    public function testThrowsWhenPayloadInnIsInvalid(): void
    {
        $this->expectException(CompanyProviderException::class);

        (new CheckoMapper())->companyMap(new Inn('7707083893'), [
            'ИНН' => '123',
            'ОГРН' => '1027700132195',
            'НаимПолн' => 'Test',
        ]);
    }

    public function testMapsFinances(): void
    {
        $dto = (new CheckoMapper())->financesMap([
            'company' => [
                'ОГРН' => '1027700198767',
                'ИНН' => '7707049388',
                'НаимПолн' => 'ПАО "РОСТЕЛЕКОМ"',
                'Статус' => 'Действует',
                'ЮрАдрес' => 'г. Санкт-Петербург, Синопская наб., д. 14',
            ],
            'data' => [2021 => [2110 => 350588729000, 2400 => 17630466000]],
            'bo.nalog.ru' => ['ID' => 7136551, 'Отчет' => [2021 => 'https://bo.nalog.gov.ru/download/bfo/pdf/40962744']],
        ]);

        self::assertSame('7707049388', $dto->company->inn);
        self::assertSame('Действует', $dto->company->status);
        self::assertSame('г. Санкт-Петербург, Синопская наб., д. 14', $dto->company->legalAddress);
        self::assertSame(350588729000, $dto->statements[2021][2110]);
        self::assertSame(7136551, $dto->boNalog?->id);
        self::assertSame('https://bo.nalog.gov.ru/download/bfo/pdf/40962744', $dto->boNalog?->reportUrls[2021]);
    }

    public function testFinancesWithoutBoNalog(): void
    {
        $dto = (new CheckoMapper())->financesMap([
            'company' => ['ОГРН' => '1027700198767', 'ИНН' => '7707049388', 'НаимСокр' => 'РОСТЕЛЕКОМ'],
        ]);

        self::assertSame([], $dto->statements);
        self::assertNull($dto->boNalog);
        self::assertSame('Неизвестно', $dto->company->status);
    }

    public function testFinancesThrowsWithoutCompany(): void
    {
        $this->expectException(CompanyProviderException::class);

        (new CheckoMapper())->financesMap(['data' => []]);
    }
}
