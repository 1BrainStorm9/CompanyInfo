<?php

declare(strict_types=1);

namespace CompanyInfo\Presentation;

use CompanyInfo\Application\Auth\AuthService;
use CompanyInfo\Application\Auth\EmailAlreadyTakenException;
use CompanyInfo\Presentation\Http\Request;
use CompanyInfo\Presentation\Http\Response;

final readonly class AuthController
{
    public function __construct(private AuthService $authService) {}

    public function register(Request $request): Response
    {
        [$email, $password] = $this->credentials($request);

        if ($email === null || $password === null) {
            return Response::json(['error' => 'Fields "email" and "password" are required'], 400);
        }

        try {
            $user = $this->authService->register($email, $password);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        } catch (EmailAlreadyTakenException) {
            return Response::json(['error' => 'Email is already registered'], 409);
        }

        return Response::json(['id' => $user->id, 'email' => $user->email], 201);
    }

    public function login(Request $request): Response
    {
        [$email, $password] = $this->credentials($request);

        if ($email === null || $password === null) {
            return Response::json(['error' => 'Fields "email" and "password" are required'], 400);
        }

        $token = $this->authService->login($email, $password);

        if ($token === null) {
            return Response::json(['error' => 'Invalid credentials'], 401);
        }

        return Response::json([
            'token' => $token->token,
            'tokenType' => 'Bearer',
            'expiresAt' => gmdate(DATE_ATOM, $token->expiresAt),
        ], 200);
    }

    /**
     * @return array{?string, ?string}
     */
    private function credentials(Request $request): array
    {
        $body = $request->json();
        $email = $body['email'] ?? null;
        $password = $body['password'] ?? null;

        return [
            is_string($email) ? $email : null,
            is_string($password) ? $password : null,
        ];
    }
}
