<?php

declare(strict_types=1);

namespace CompanyInfo\Presentation\Http;

use JsonException;

final readonly class Response
{
    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    private function __construct(
        private array $body,
        private int $statusCode,
        private array $headers = [],
    ) {}

    /**
     * @param array<string, mixed> $body
     */
    public static function json(array $body, int $statusCode): self
    {
        if ($statusCode < 100 || $statusCode > 599) {
            throw new \InvalidArgumentException("Invalid status code $statusCode");
        }
        return new self($body, $statusCode, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public function withHeader(string $name, string $value): self
    {
        $headers = [...$this->headers, $name => $value];

        return new self($this->body, $this->statusCode, $headers);
    }

    /**
     * @throws JsonException
     */
    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }

        echo json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    public function body(): array
    {
        return $this->body;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }
}
