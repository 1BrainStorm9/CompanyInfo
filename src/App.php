<?php

declare(strict_types=1);

namespace CompanyInfo;

use CompanyInfo\Application\Auth\AuthService;
use CompanyInfo\Application\CompanyProviderException;
use CompanyInfo\Presentation\Http\Request;
use CompanyInfo\Presentation\Http\Response;
use CompanyInfo\Presentation\Http\Router;
use JsonException;

final readonly class App
{
    /**
     * @param AuthService|null $auth null — без проверки токена (для тестов)
     * @param list<string> $publicPathPrefixes пути, доступные без токена
     */
    public function __construct(
        private Router $router,
        private ?AuthService $auth = null,
        private array $publicPathPrefixes = ['/auth/'],
    ) {}

    public function handle(Request $request): Response
    {
        if (!$this->isAuthorized($request)) {
            return Response::json(['error' => 'Unauthorized'], 401)
                ->withHeader('WWW-Authenticate', 'Bearer');
        }

        try {
            return $this->router->dispatch($request);
        } catch (\InvalidArgumentException) {
            return Response::json(['error' => 'Bad request'], 400);
        } catch (CompanyProviderException $e) {
            error_log((string) $e);
            return Response::json(['error' => 'Company data provider is unavailable'], 502);
        } catch (\Throwable $e) {
            error_log((string) $e);
            return Response::json(['error' => 'Internal server error'], 500);
        }
    }

    private function isAuthorized(Request $request): bool
    {
        if ($this->auth === null) {
            return true;
        }

        foreach ($this->publicPathPrefixes as $prefix) {
            if (str_starts_with($request->path(), $prefix)) {
                return true;
            }
        }

        $token = $request->bearerToken();

        return $token !== null && $this->auth->authenticate($token) !== null;
    }

    /**
     * @throws JsonException
     */
    public function run(): void
    {
        try {
            $request = Request::fromServer($_SERVER, (string) file_get_contents('php://input'));
        } catch (\InvalidArgumentException) {
            Response::json(['error' => 'Bad request'], 400)->send();

            return;
        }

        $this->handle($request)->send();
    }
}
