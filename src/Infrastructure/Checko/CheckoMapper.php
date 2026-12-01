<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Checko;

use CompanyInfo\Application\CompanyProviderException;
use CompanyInfo\Application\Dto\BoNalogDto;
use CompanyInfo\Application\Dto\CompanyDto;
use CompanyInfo\Application\Dto\FinancesDto;
use CompanyInfo\Domain\CompanyIdentifierInterface;
use CompanyInfo\Domain\Inn;

final class CheckoMapper
{
    private const string UNKNOWN_STATUS = 'Неизвестно';

    /**
     * @param array<string, mixed> $data
     */
    public function companyMap(CompanyIdentifierInterface $identifier, array $data): CompanyDto
    {
        $isEntrepreneur = $identifier->isIndividual();

        $inn = $data['ИНН'] ?? null;
        $ogrn = $data[$isEntrepreneur ? 'ОГРНИП' : 'ОГРН'] ?? null;
        $name = $isEntrepreneur
            ? ($data['ФИО'] ?? null)
            : ($data['НаимПолн'] ?? $data['НаимСокр'] ?? null);

        if (!is_string($inn) || !is_string($ogrn) || !is_string($name)) {
            throw new CompanyProviderException('Checko returned an unexpected company payload');
        }

        try {
            new Inn($inn);
        } catch (\InvalidArgumentException $e) {
            throw new CompanyProviderException('Checko returned an invalid INN', previous: $e);
        }

        $status = $data['Статус']['Наим'] ?? null;

        return new CompanyDto(
            inn: $inn,
            ogrn: $ogrn,
            fullName: $name,
            status: is_string($status) ? $status : self::UNKNOWN_STATUS,
            legalAddress: $this->extractAddress($data, $isEntrepreneur),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function financesMap(array $data): FinancesDto
    {
        $company = $data['company'] ?? null;
        $inn = $company['ИНН'] ?? null;
        $ogrn = $company['ОГРН'] ?? null;
        $name = $company['НаимПолн'] ?? $company['НаимСокр'] ?? null;

        if (!is_string($inn) || !is_string($ogrn) || !is_string($name)) {
            throw new CompanyProviderException('Checko returned an unexpected finances payload');
        }

        $status = $company['Статус'] ?? null;
        $address = $company['ЮрАдрес'] ?? null;

        /** @var array<int, array<int, int>> $statements */
        $statements = is_array($data['data'] ?? null) ? $data['data'] : [];
        $boNalog = $data['bo.nalog.ru'] ?? null;

        return new FinancesDto(
            company: new CompanyDto(
                inn: $inn,
                ogrn: $ogrn,
                fullName: $name,
                status: is_string($status) ? $status : self::UNKNOWN_STATUS,
                legalAddress: is_string($address) && $address !== '' ? $address : null,
            ),
            statements: $statements,
            boNalog: $boNalog === null ? null : new BoNalogDto($boNalog['ID'], $boNalog['Отчет'] ?? []),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractAddress(array $data, bool $isEntrepreneur): ?string
    {
        $address = $isEntrepreneur
            ? ($data['НасПункт'] ?? null)
            : ($data['ЮрАдрес']['АдресРФ'] ?? null);

        return is_string($address) && $address !== '' ? $address : null;
    }
}
