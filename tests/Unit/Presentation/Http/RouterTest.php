<?php

declare(strict_types=1);

namespace Unit\Presentation\Http;

use CompanyInfo\Presentation\Http\Request;
use CompanyInfo\Presentation\Http\Response;
use CompanyInfo\Presentation\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testDispatchesRouteWithParameter(): void
    {
        $router = new Router();
        $router->add('GET', '/companies/{inn}', fn(Request $request, string $inn) => Response::json(['inn' => $inn], 200));

        $response = $router->dispatch($this->request('GET', '/companies/7707083893'));

        self::assertSame(200, $response->statusCode());
        self::assertSame(['inn' => '7707083893'], $response->body());
    }

    public function testReturnsNotFoundForUnknownPath(): void
    {
        $router = new Router();
        $router->add('GET', '/companies/{inn}', fn(Request $request, string $inn) => Response::json([], 200));

        $response = $router->dispatch($this->request('GET', '/companies/7707083893/extra'));

        self::assertSame(404, $response->statusCode());
        self::assertSame(['error' => 'Route not found'], $response->body());
    }

    public function testReturnsMethodNotAllowedWithAllowHeader(): void
    {
        $router = new Router();
        $router->add('GET', '/companies/{inn}', fn(Request $request, string $inn) => Response::json([], 200));
        $router->add('HEAD', '/companies/{inn}', fn(Request $request, string $inn) => Response::json([], 200));

        $response = $router->dispatch($this->request('DELETE', '/companies/7707083893'));

        self::assertSame(405, $response->statusCode());
        self::assertSame('GET, HEAD', $response->headers()['Allow']);
    }

    private function request(string $method, string $uri): Request
    {
        return Request::fromServer(['REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri]);
    }
}
