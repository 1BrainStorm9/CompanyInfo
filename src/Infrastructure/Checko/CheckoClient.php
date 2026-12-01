<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Checko;

use CompanyInfo\Application\CompanyProviderException;
use CompanyInfo\Infrastructure\Http\HttpClientInterface;
use CompanyInfo\Infrastructure\Http\HttpException;

final readonly class CheckoClient
{
    private const string BASE_URL = 'https://api.checko.ru/v2';

    public function __construct(
        private HttpClientInterface $http,
        private string $apiKey,
    ) {}

    /**
     * @param array<string, string> $query
     * @return array<string, mixed>|null null, если Checko ответил 404 (не найдено)
     */
    public function get(string $endpoint, array $query): ?array
    {
        $url = self::BASE_URL . $endpoint . '?' . http_build_query(['key' => $this->apiKey, ...$query]);

        try {
            $response = $this->http->get($url, ['Accept' => 'application/json']);
        } catch (HttpException $e) {
            throw new CompanyProviderException('Checko is unavailable', previous: $e);
        }

        if ($response->statusCode === 404) {
            return null;
        }

        try {
            $json = json_decode($response->body, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new CompanyProviderException("Checko returned invalid JSON (HTTP $response->statusCode)", previous: $e);
        }

        $meta = is_array($json) ? ($json['meta'] ?? []) : [];

        if ($response->statusCode !== 200 || ($meta['status'] ?? null) !== 'ok') {
            $message = $meta['message'] ?? 'unknown error';
            throw new CompanyProviderException("Checko error (HTTP $response->statusCode): $message");
        }

        return $json;
    }
}