<?php

declare(strict_types=1);

namespace CompanyInfo\Application\Auth;

use CompanyInfo\Application\Dto\IssuedTokenDto;
use CompanyInfo\Application\Dto\UserDto;
use InvalidArgumentException;
use Random\RandomException;

final readonly class AuthService
{
    private const int MIN_PASSWORD_LENGTH = 8;

    /**
     * Хеш-заглушка: при неизвестном email всё равно вызываем password_verify,
     * чтобы по времени ответа нельзя было узнать, зарегистрирован ли email.
     */
    private const string DUMMY_HASH = '$2y$12$FW44IBv/ZgcS/OQCTulA1.2/E2.39TpiT.YzAKhZBa8pDEn5IyV6W';

    public function __construct(
        private UserRepositoryInterface $users,
        private TokenRepositoryInterface $tokens,
        private int $tokenTtlSeconds,
    ) {}

    /**
     * @throws InvalidArgumentException
     * @throws EmailAlreadyTakenException
     */
    public function register(string $email, string $password): UserDto
    {
        $email = $this->normalizeEmail($email);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email');
        }

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException('Password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters');
        }

        if ($this->users->findByEmail($email) !== null) {
            throw new EmailAlreadyTakenException('Email is already registered');
        }

        return $this->users->create($email, password_hash($password, PASSWORD_DEFAULT), time());
    }

    /**
     * @throws RandomException
     */
    public function login(string $email, string $password): ?IssuedTokenDto
    {
        $user = $this->users->findByEmail($this->normalizeEmail($email));
        $passwordMatches = password_verify($password, $user->passwordHash ?? self::DUMMY_HASH);

        if ($user === null || !$passwordMatches) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $now = time();
        $expiresAt = $now + $this->tokenTtlSeconds;

        $this->tokens->save($user->id, hash('sha256', $token), $expiresAt, $now);

        return new IssuedTokenDto($token, $expiresAt);
    }

    public function authenticate(string $token): ?int
    {
        if ($token === '') {
            return null;
        }

        return $this->tokens->findUserIdByValidToken(hash('sha256', $token), time());
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
