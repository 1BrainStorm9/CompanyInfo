<?php

declare(strict_types=1);

namespace Unit\Domain;

use CompanyInfo\Domain\Inn;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InnTest extends TestCase
{
    #[DataProvider('validInnCases')]
    public function testAcceptsValidInn(string $value): void
    {
        $inn = new Inn($value);

        self::assertSame($value, $inn->inn);
    }

    #[DataProvider('invalidCheckDigitInnCases')]
    public function testRejectsInnWithInvalidCheckDigit(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Invalid INN checksum');

        new Inn($value);
    }

    #[DataProvider('invalidFormatInnCases')]
    public function testRejectsInnWithInvalidFormat(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Invalid INN format');

        new Inn($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validInnCases(): array
    {
        return [
            '10 digits' => ['7707083893'],
            'remainder 9 stays 9' => ['7700000009'],
            'remainder 10 becomes 0' => ['7700000070'],
            '12 digits' => ['123456789047'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCheckDigitInnCases(): array
    {
        return [
            'invalid check digit for 10 digits' => ['7707083894'],
            'invalid first check digit for 12 digits' => ['123456789054'],
            'invalid second check digit for 12 digits' => ['123456789048'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidFormatInnCases(): array
    {
        return [
            '9 digits' => ['123456789'],
            '11 digits' => ['12345678901'],
            '13 digits' => ['1234567890123'],
            'trailing space' => ['7707083893 '],
        ];
    }
}
