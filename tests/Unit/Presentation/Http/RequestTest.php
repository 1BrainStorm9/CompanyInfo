<?php

declare(strict_types=1);

namespace Unit\Presentation\Http;

use CompanyInfo\Presentation\Http\Request;
use PHPUnit\Framework\TestCase;

class RequestTest extends TestCase
{
    public function testAcceptUri(): void
    {
        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/companies/7707083893?debug=1',
        ];

        $request = Request::fromServer($server);

        self::assertSame('GET', $request->method());
        self::assertSame('/companies/7707083893', $request->path());
    }

    public function testRejectsMissingUri(): void
    {
        $server = [
            'REQUEST_URI' => 123,
        ];

        $this->expectException(\InvalidArgumentException::class);

        Request::fromServer($server);
    }

    public function testReadsHeadersCaseInsensitive(): void
    {
        $request = Request::fromServer([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/',
            'HTTP_AUTHORIZATION' => 'Bearer abc',
            'HTTP_X_REQUEST_ID' => '42',
        ]);

        self::assertSame('Bearer abc', $request->header('Authorization'));
        self::assertSame('42', $request->header('x-request-id'));
        self::assertNull($request->header('Accept'));
    }

    public function testExtractsBearerToken(): void
    {
        self::assertSame('abc', $this->withAuth('Bearer abc')->bearerToken());
        self::assertNull($this->withAuth('Basic abc')->bearerToken());
        self::assertNull($this->withAuth(null)->bearerToken());
    }

    public function testParsesJsonObjectBody(): void
    {
        $request = Request::fromServer(['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'], '{"email":"a@b.c"}');

        self::assertSame(['email' => 'a@b.c'], $request->json());
    }

    public function testRejectsInvalidJsonBody(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Request::fromServer(['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'], '{oops')->json();
    }

    public function testRejectsJsonListBody(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Request::fromServer(['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'], '[1,2]')->json();
    }

    private function withAuth(?string $authorization): Request
    {
        $server = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/'];
        if ($authorization !== null) {
            $server['HTTP_AUTHORIZATION'] = $authorization;
        }

        return Request::fromServer($server);
    }
}
