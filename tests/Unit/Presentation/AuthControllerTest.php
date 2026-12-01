<?php

declare(strict_types=1);

namespace Unit\Presentation;

use CompanyInfo\Application\Auth\AuthService;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteConnection;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteTokenRepository;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteUserRepository;
use CompanyInfo\Presentation\AuthController;
use CompanyInfo\Presentation\Http\Request;
use PHPUnit\Framework\TestCase;

final class AuthControllerTest extends TestCase
{
    private AuthController $controller;

    protected function setUp(): void
    {
        $pdo = SqliteConnection::create(':memory:');
        $auth = new AuthService(new SqliteUserRepository($pdo), new SqliteTokenRepository($pdo), 3600);
        $this->controller = new AuthController($auth);
    }

    public function testRegisterReturnsCreatedUser(): void
    {
        $response = $this->controller->register($this->post(['email' => 'user@example.com', 'password' => 'secret123']));

        self::assertSame(201, $response->statusCode());
        self::assertSame('user@example.com', $response->body()['email']);
        self::assertArrayNotHasKey('password', $response->body());
    }

    public function testRegisterRejectsMissingFields(): void
    {
        $response = $this->controller->register($this->post(['email' => 'user@example.com']));

        self::assertSame(400, $response->statusCode());
    }

    public function testRegisterRejectsShortPassword(): void
    {
        $response = $this->controller->register($this->post(['email' => 'user@example.com', 'password' => '123']));

        self::assertSame(400, $response->statusCode());
        self::assertSame(['error' => 'Password must be at least 8 characters'], $response->body());
    }

    public function testRegisterReturnsConflictForTakenEmail(): void
    {
        $this->controller->register($this->post(['email' => 'user@example.com', 'password' => 'secret123']));

        $response = $this->controller->register($this->post(['email' => 'user@example.com', 'password' => 'secret123']));

        self::assertSame(409, $response->statusCode());
    }

    public function testLoginReturnsToken(): void
    {
        $this->controller->register($this->post(['email' => 'user@example.com', 'password' => 'secret123']));

        $response = $this->controller->login($this->post(['email' => 'user@example.com', 'password' => 'secret123']));

        self::assertSame(200, $response->statusCode());
        self::assertSame('Bearer', $response->body()['tokenType']);
        self::assertSame(64, strlen($response->body()['token']));
    }

    public function testLoginRejectsWrongPassword(): void
    {
        $this->controller->register($this->post(['email' => 'user@example.com', 'password' => 'secret123']));

        $response = $this->controller->login($this->post(['email' => 'user@example.com', 'password' => 'wrong-pass']));

        self::assertSame(401, $response->statusCode());
        self::assertSame(['error' => 'Invalid credentials'], $response->body());
    }

    public function testInvalidJsonBubblesAsBadRequest(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->controller->login(Request::fromServer(['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/auth/login'], '{oops'));
    }

    /**
     * @param array<string, string> $body
     */
    private function post(array $body): Request
    {
        return Request::fromServer(['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'], (string) json_encode($body));
    }
}
