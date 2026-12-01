<?php

declare(strict_types=1);

namespace Unit\Domain;

use CompanyInfo\Domain\CompanyIdentifierParser;
use CompanyInfo\Domain\Inn;
use CompanyInfo\Domain\Ogrn;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CompanyIdentifierParserTest extends TestCase
{
    #[DataProvider('validCases')]
    public function testParsesByLength(string $raw, string $expectedClass): void
    {
        self::assertInstanceOf($expectedClass, CompanyIdentifierParser::parse($raw));
    }

    #[DataProvider('invalidCases')]
    public function testRejectsInvalidInput(string $raw): void
    {
        $this->expectException(InvalidArgumentException::class);

        CompanyIdentifierParser::parse($raw);
    }

    public function testNonDigitInputHasUnifiedMessage(): void
    {
        $this->expectExceptionMessage('Invalid INN or OGRN');

        CompanyIdentifierParser::parse('abc');
    }

    /**
     * @return array<string, array{string, class-string}>
     */
    public static function validCases(): array
    {
        return [
            'legal entity INN' => ['7707083893', Inn::class],
            'individual INN' => ['123456789047', Inn::class],
            'legal entity OGRN' => ['1027700132195', Ogrn::class],
            'individual OGRN' => ['304500116000157', Ogrn::class],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCases(): array
    {
        return [
            'empty' => [''],
            'letters' => ['abc'],
            'letters with valid length' => ['abcdefghij'],
            'wrong length' => ['12345678901'],
            'surrounding spaces' => [' 7707083893 '],
            'newline' => ["7707083893\n"],
            'invalid INN checksum' => ['7707083894'],
            'invalid OGRN checksum' => ['1027700132196'],
        ];
    }
}
