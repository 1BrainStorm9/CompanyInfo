<?php

declare(strict_types=1);

namespace Unit;

use CompanyInfo\App;
use CompanyInfo\Application\Auth\AuthService;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteConnection;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteTokenRepository;
use CompanyInfo\Infrastructure\Persistence\Sqlite\SqliteUserRepository;
use CompanyInfo\Presentation\Http\Request;
use CompanyInfo\Presentation\Http\Response;
use CompanyInfo\Presentation\Http\Router;
use PHPUnit\Framework\TestCase;

final class AppTest extends TestCase
{
    public function testReturnsHandlerResponse(): void
    {
        $response = $this->handle(fn() => Response::json(['ok' => true], 200));

        self::assertSame(200, $response->statusCode());
        self::assertSame(['ok' => true], $response->body());
    }

    public function testReturnsBadRequestOnInvalidArgument(): void
    {
        $response = $this->handle(fn() => throw new \InvalidArgumentException('bad'));

        self::assertSame(400, $response->statusCode());
        self::assertSame(['error' => 'Bad request'], $response->body());
    }

    public function testReturnsInternalErrorOnOtherException(): void
    {
        $previousLog = ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null');

        $response = $this->handle(fn() => throw new \RuntimeException('secret details'));

        ini_set('error_log', (string) $previousLog);

        self::assertSame(500, $response->statusCode());
        self::assertSame(['error' => 'Internal server error'], $response->body());
    }

    public function testRejectsRequestWithoutToken(): void
    {
        $response = $this->handleWithAuth('/test', null);

        self::assertSame(401, $response->statusCode());
        self::assertSame(['error' => 'Unauthorized'], $response->body());
        self::assertSame('Bearer', $response->headers()['WWW-Authenticate']);
    }

    public function testRejectsRequestWithWrongToken(): void
    {
        self::assertSame(401, $this->handleWithAuth('/test', 'Bearer wrong')->statusCode());
    }

    public function testRejectsTokenWithoutBearerPrefix(): void
    {
        $token = $this->issueToken();

        self::assertSame(401, $this->handleWithAuth('/test', $token)->statusCode());
    }

    public function testAcceptsTokenFromLogin(): void
    {
        $token = $this->issueToken();

        self::assertSame(200, $this->handleWithAuth('/test', 'Bearer ' . $token)->statusCode());
    }

    public function testAuthRoutesArePublic(): void
    {
        self::assertSame(200, $this->handleWithAuth('/auth/login', null)->statusCode());
    }

    private function handle(\Closure $handler): Response
    {
        $router = new Router();
        $router->add('GET', '/test', $handler);

        return (new App($router))->handle(Request::fromServer(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/test']));
    }

    private ?AuthService $auth = null;

    private function auth(): AuthService
    {
        $pdo = SqliteConnection::create(':memory:');

        return $this->auth ??= new AuthService(new SqliteUserRepository($pdo), new SqliteTokenRepository($pdo), 3600);
    }

    private function issueToken(): string
    {
        $this->auth()->register('user@example.com', 'secret123');

        return $this->auth()->login('user@example.com', 'secret123')->token;
    }

    private function handleWithAuth(string $path, ?string $authorization): Response
    {
        $router = new Router();
        $router->add('GET', '/test', fn() => Response::json(['ok' => true], 200));
        $router->add('GET', '/auth/login', fn() => Response::json(['ok' => true], 200));

        $server = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $path];
        if ($authorization !== null) {
            $server['HTTP_AUTHORIZATION'] = $authorization;
        }

        return (new App($router, $this->auth()))->handle(Request::fromServer($server));
    }
}
