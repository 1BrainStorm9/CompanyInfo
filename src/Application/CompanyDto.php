<?php

declare(strict_types=1);

namespace CompanyInfo\Application;

use CompanyInfo\Domain\Inn;

readonly class CompanyDto {
    public function __construct(
        public Inn $inn,
        public string $ogrn,
        public string $fullName,
        public string $status, //Дальше enum возможно сделаем
        public ?string $legalAddress,
    ){}
}