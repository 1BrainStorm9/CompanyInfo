<?php

declare(strict_types=1);

namespace Unit\Domain;

use CompanyInfo\Domain\Ogrn;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OgrnTest extends TestCase
{
    #[DataProvider('validOgrnCases')]
    public function testAcceptsValidOgrn(string $value, bool $isIndividual): void
    {
        $ogrn = new Ogrn($value);

        self::assertSame($value, $ogrn->ogrn);
        self::assertSame($isIndividual, $ogrn->isIndividual());
        self::assertSame(['ogrn' => $value], $ogrn->toQuery());
    }

    #[DataProvider('invalidChecksumOgrnCases')]
    public function testRejectsOgrnWithInvalidChecksum(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Invalid OGRN checksum');

        new Ogrn($value);
    }

    #[DataProvider('invalidFormatOgrnCases')]
    public function testRejectsOgrnWithInvalidFormat(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Invalid OGRN format');

        new Ogrn($value);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function validOgrnCases(): array
    {
        return [
            'legal entity, starts with 1' => ['1027700132195', false],
            'legal entity, starts with 5' => ['5087746119951', false],
            'individual' => ['304500116000157', true],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidChecksumOgrnCases(): array
    {
        return [
            'legal entity' => ['1027700132196'],
            'individual' => ['304500116000158'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidFormatOgrnCases(): array
    {
        return [
            '12 digits' => ['102770013219'],
            '14 digits' => ['10277001321950'],
            'legal entity starts with 2' => ['2027700132195'],
            'individual starts with 1' => ['104500116000157'],
            'letters' => ['10277001321ab'],
            'trailing space' => ['1027700132195 '],
        ];
    }
}
