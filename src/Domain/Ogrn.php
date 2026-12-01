<?php

declare(strict_types=1);

namespace CompanyInfo\Domain;

final readonly class Ogrn implements CompanyIdentifierInterface
{
    private const int INDIVIDUAL_LENGTH = 15;

    public function __construct(public string $ogrn)
    {
        if (!$this->hasValidFormat($ogrn)) {
            throw new \InvalidArgumentException('Invalid OGRN format');
        }

        if (!$this->hasValidChecksum($ogrn)) {
            throw new \InvalidArgumentException('Invalid OGRN checksum');
        }
    }

    public function isIndividual(): bool
    {
        return strlen($this->ogrn) === self::INDIVIDUAL_LENGTH;
    }

    /**
     * @return array{ogrn: string}
     */
    public function toQuery(): array
    {
        return ['ogrn' => $this->ogrn];
    }

    /**
     * 13 digits (legal entity): first digit is 1 or 5
     * 15 digits (individual):   first digit is 3
     */
    private function hasValidFormat(string $value): bool
    {
        return preg_match('/\A(?:[15]\d{12}|3\d{14})\z/', $value) === 1;
    }

    /**
     * 13 digits: (int) first 12 digits % 11 % 10 === last digit
     * 15 digits: (int) first 14 digits % 13 % 10 === last digit
     */
    private function hasValidChecksum(string $value): bool
    {
        $divisor = $this->isIndividual() ? 13 : 11;
        $lastIndex = strlen($value) - 1;

        $number = (int) substr($value, 0, $lastIndex);

        return $number % $divisor % 10 === (int) $value[$lastIndex];
    }
}