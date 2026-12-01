<?php

declare(strict_types=1);

namespace Unit\Application\Auth;

use CompanyInfo\Application\Auth\AuthService;
use CompanyInfo\Application\Auth\EmailAlreadyTakenException;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteConnection;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteTokenRepository;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteUserRepository;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    private \PDO $pdo;

    private AuthService $auth;

    protected function setUp(): void
    {
        $this->pdo = SqliteConnection::create(':memory:');
        $this->auth = $this->service(ttl: 3600);
    }

    public function testRegistersUserWithHashedPassword(): void
    {
        $user = $this->auth->register('  User@Example.com ', 'secret123');

        self::assertSame('user@example.com', $user->email);
        self::assertNotSame('secret123', $user->passwordHash);
        self::assertTrue(password_verify('secret123', $user->passwordHash));
    }

    public function testRejectsInvalidEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->auth->register('not-an-email', 'secret123');
    }

    public function testRejectsShortPassword(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->auth->register('user@example.com', 'short');
    }

    public function testRejectsDuplicateEmail(): void
    {
        $this->auth->register('user@example.com', 'secret123');

        $this->expectException(EmailAlreadyTakenException::class);

        $this->auth->register('USER@example.com', 'another123');
    }

    public function testLoginIssuesTokenThatAuthenticates(): void
    {
        $user = $this->auth->register('user@example.com', 'secret123');

        $issued = $this->auth->login('user@example.com', 'secret123');

        self::assertNotNull($issued);
        self::assertSame(64, strlen($issued->token));
        self::assertGreaterThan(time(), $issued->expiresAt);
        self::assertSame($user->id, $this->auth->authenticate($issued->token));
    }

    public function testStoresOnlyTokenHash(): void
    {
        $this->auth->register('user@example.com', 'secret123');
        $issued = $this->auth->login('user@example.com', 'secret123');

        $stored = $this->pdo->query('SELECT token_hash FROM api_tokens')->fetchColumn();

        self::assertSame(hash('sha256', $issued->token), $stored);
    }

    public function testLoginFailsWithWrongPassword(): void
    {
        $this->auth->register('user@example.com', 'secret123');

        self::assertNull($this->auth->login('user@example.com', 'wrong-password'));
    }

    public function testLoginFailsForUnknownEmail(): void
    {
        self::assertNull($this->auth->login('nobody@example.com', 'secret123'));
    }

    public function testRejectsUnknownToken(): void
    {
        self::assertNull($this->auth->authenticate('unknown'));
        self::assertNull($this->auth->authenticate(''));
    }

    public function testRejectsExpiredToken(): void
    {
        $auth = $this->service(ttl: -1);
        $auth->register('user@example.com', 'secret123');

        $issued = $auth->login('user@example.com', 'secret123');

        self::assertNull($auth->authenticate($issued->token));
    }

    private function service(int $ttl): AuthService
    {
        return new AuthService(new SqliteUserRepository($this->pdo), new SqliteTokenRepository($this->pdo), $ttl);
    }
}
