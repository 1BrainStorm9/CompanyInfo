<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Http;

final readonly class CurlHttpClient implements HttpClientInterface
{
    public function __construct(private int $timeoutSeconds = 5) {}

    public function get(string $url, array $headers = []): HttpResponse
    {
        $curl = curl_init($url);

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = "$name: $value";
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeoutSeconds,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_HTTPHEADER => $headerLines,
        ]);

        $body = curl_exec($curl);

        if ($body === false) {
            throw new HttpException('HTTP request failed: ' . curl_error($curl));
        }

        return new HttpResponse(curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $body);
    }
}
