<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Http;

interface HttpClientInterface
{
    /**
     * @param array<string, string> $headers
     * @throws HttpException если запрос не удалось выполнить (сеть, таймаут)
     */
    public function get(string $url, array $headers = []): HttpResponse;
}