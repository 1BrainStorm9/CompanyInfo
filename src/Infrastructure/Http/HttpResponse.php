<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Http;

final readonly class HttpResponse
{
    public function __construct(
        public int $statusCode,
        public string $body,
    ) {}
}