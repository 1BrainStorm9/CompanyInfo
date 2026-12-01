<?php

declare(strict_types=1);

namespace CompanyInfo\Domain;

use InvalidArgumentException;

final class CompanyIdentifierParser
{
    /**
     * Picks INN (10 or 12 digits) or OGRN (13 or 15 digits) by length.
     *
     * @throws InvalidArgumentException
     */
    public static function parse(string $raw): CompanyIdentifierInterface
    {
        if (!ctype_digit($raw)) {
            throw new InvalidArgumentException('Invalid INN or OGRN');
        }

        return match (strlen($raw)) {
            10, 12 => new Inn($raw),
            13, 15 => new Ogrn($raw),
            default => throw new InvalidArgumentException('Invalid INN or OGRN'),
        };
    }
}
