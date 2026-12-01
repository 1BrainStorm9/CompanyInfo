<?php declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Config;

final class EnvLoader
{
    public static function load(string $path): void
    {
        if (!is_file($path)) return;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            if (getenv($k) === false) putenv("$k=$v");
        }
    }
}