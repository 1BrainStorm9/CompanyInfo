<?php

declare(strict_types=1);

namespace Unit\Presentation\Http;

use CompanyInfo\Presentation\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ResponseTest extends TestCase
{
    public function testReturnResponse(): void
    {
        $response = Response::json($this->body, 200);

        self::assertSame('testValue', $response->body()['testKey']);
        self::assertSame(200, $response->statusCode());
    }
    #[DataProvider('invalidStatusCodeCases')]
    public function testResponseWithInvalidStatusCode(int $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Response::json($this->body, $value);
    }

    /** @var array<string, string> */
    private array $body = ['testKey' => 'testValue'];

    /**
     * @return array<string, array{int}>
     */
    public static function invalidStatusCodeCases(): array
    {
        return ['lower' => [99], 'upper' => [699]];
    }
}
