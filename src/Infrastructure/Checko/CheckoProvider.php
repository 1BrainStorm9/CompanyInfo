<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Checko;

use CompanyInfo\Application\CompanyProviderInterface;
use CompanyInfo\Domain\Inn;
use \CompanyInfo\Application\CompanyDto;

final class CheckoProvider implements CompanyProviderInterface {

    public function findByInn(Inn $inn): ?CompanyDto {
        
        if ($inn->inn !== '7707083893') {
            return null;
        }    


        return new CompanyDto(
            inn: $inn,
            ogrn: '1237700000010',
            fullName: 'ООО «Тестовая компания»',
            status: 'Действующая',
            legalAddress: 'г. Москва, ул. Тестовая, д. 1',
        );
    }
}