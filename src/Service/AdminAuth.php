<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Session;

final class AdminAuth
{
    private const SESSION_KEY = 'is_admin';

    public function __construct(
        private readonly string $passwordHash,
        private readonly LoginThrottle $throttle,
    ) {
    }

    public function isAdmin(): bool
    {
        return Session::get(self::SESSION_KEY) === true;
    }

    public function attempt(string $password): bool
    {
        $this->throttle->ensureAllowed(LoginThrottle::SCOPE_ADMIN);
        if ($password === '' || !password_verify($password, $this->passwordHash)) {
            $this->throttle->recordFailure(LoginThrottle::SCOPE_ADMIN);

            return false;
        }
        Session::regenerate();
        Session::set(self::SESSION_KEY, true);

        return true;
    }

    public function logout(): void
    {
        Session::forget(self::SESSION_KEY);
        Session::regenerate();
    }
}
