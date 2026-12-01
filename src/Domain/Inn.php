<?php

declare(strict_types=1);

namespace CompanyInfo\Domain;

final readonly class Inn implements CompanyIdentifierInterface
{
    private const array CHECK_DIGIT_10_WEIGHTS = [2, 4, 10, 3, 5, 9, 4, 6, 8];
    private const array CHECK_DIGIT_11_WEIGHTS = [7, 2, 4, 10, 3, 5, 9, 4, 6, 8];
    private const array CHECK_DIGIT_12_WEIGHTS = [3, 7, 2, 4, 10, 3, 5, 9, 4, 6, 8];

    private const int LEGAL_ENTITY_INN_LENGTH = 10;

    private const int INDIVIDUAL_INN_LENGTH = 12;

    public function __construct(public string $inn)
    {

        if (!$this->hasValidFormat($inn)) {
            throw new \InvalidArgumentException('Invalid INN format');
        }

        if (!$this->hasValidChecksum($inn)) {
            throw new \InvalidArgumentException('Invalid INN checksum');
        }
    }

    /**
     * @return array{inn: string}
     */
    public function toQuery(): array
    {
        return ['inn' => $this->inn];
    }

    public function isIndividual(): bool
    {
        return strlen($this->inn) === self::INDIVIDUAL_INN_LENGTH;
    }

    private function hasValidFormat(string $inn): bool
    {
        return preg_match('/\A(?:[0-9]{10}|[0-9]{12})\z/', $inn) === 1;
    }

    /**
     * 10 digits (legal entity): sum(inn[i] * CHECK_DIGIT_10_WEIGHTS[i]) % 11 % 10 === inn[9]
     * 12 digits (individual):
     *   - sum(inn[i] * CHECK_DIGIT_11_WEIGHTS[i]) % 11 % 10 === inn[10]
     *   - sum(inn[i] * CHECK_DIGIT_12_WEIGHTS[i]) % 11 % 10 === inn[11]
     */
    private function hasValidChecksum(string $inn): bool
    {

        if (strlen($inn) === self::LEGAL_ENTITY_INN_LENGTH) {
            return $this->matchesCheckDigit(self::CHECK_DIGIT_10_WEIGHTS, $inn, checkDigitIndex: 9);
        } elseif (strlen($inn) === self::INDIVIDUAL_INN_LENGTH) {
            $firstValidation = $this->matchesCheckDigit(self::CHECK_DIGIT_11_WEIGHTS, $inn, checkDigitIndex: 10);
            $secondValidation = $this->matchesCheckDigit(self::CHECK_DIGIT_12_WEIGHTS, $inn, checkDigitIndex: 11);
            return $firstValidation && $secondValidation;
        }

        return false;
    }

    /**
     * @param list<int> $weights
     */
    private function matchesCheckDigit(array $weights, string $inn, int $checkDigitIndex): bool
    {
        $sum = 0;

        foreach ($weights as $index => $weight) {
            $sum += (int) $inn[$index] * $weight;
        }

        return (($sum % 11) % 10) === (int) $inn[$checkDigitIndex];
    }
}
