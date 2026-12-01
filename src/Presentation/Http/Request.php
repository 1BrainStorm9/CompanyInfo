<?php

declare(strict_types=1);

namespace CompanyInfo\Presentation\Http;

final readonly class Request
{
    /**
     * @param array<string, string> $headers имена в нижнем регистре
     */
    private function __construct(
        private string $method,
        private string $path,
        private array $headers = [],
        private string $body = '',
    ) {}

    /**
     * @param array<string, mixed> $server
     * @param string $body тело запроса (php://input)
     */
    public static function fromServer(array $server, string $body = ''): self
    {
        $method = $server['REQUEST_METHOD'] ?? null;
        $uri = $server['REQUEST_URI'] ?? null;

        if (!is_string($method) || !preg_match('/\A[A-Za-z]+\z/', $method)) {
            throw new \InvalidArgumentException('Invalid HTTP request method');
        }

        if ($uri === '' || !is_string($uri) || !str_starts_with($uri, '/')) {
            throw new \InvalidArgumentException('Invalid HTTP request uri');
        }

        $method = strtoupper($method);
        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            throw new \InvalidArgumentException('Invalid HTTP request path');
        }

        $headers = [];
        foreach ($server as $key => $value) {
            if (str_starts_with($key, 'HTTP_') && is_string($value)) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
            }
        }

        return new self($method, $path, $headers, $body);
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /**
     * Токен из заголовка "Authorization: Bearer <token>".
     */
    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');

        if ($header === null || !str_starts_with($header, 'Bearer ')) {
            return null;
        }

        return trim(substr($header, 7));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException тело не JSON-объект
     */
    public function json(): array
    {
        try {
            $data = json_decode($this->body, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Request body is not valid JSON', previous: $e);
        }

        if (!is_array($data) || array_is_list($data) && $data !== []) {
            throw new \InvalidArgumentException('Request body must be a JSON object');
        }

        return $data;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }
}
