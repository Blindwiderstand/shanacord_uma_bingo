<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Domain\AttemptLimit;
use App\Repository\LoginAttemptRepository;

/**
 * Slows down guessing of PINs and the admin password: after too many wrong attempts from one network,
 * further attempts are refused for a while. Counted per network across all players, and a correct
 * login doesn't reset the count (otherwise signing in to one's own account would reset it).
 */
final class LoginThrottle
{
    public const SCOPE_PIN = 'pin';
    public const SCOPE_ADMIN = 'admin';

    public function __construct(
        private readonly LoginAttemptRepository $attempts,
        private readonly string $clientIp,
    ) {
    }

    /** @throws HttpException 429 while the client has to wait */
    public function ensureAllowed(string $scope): void
    {
        $now = time();
        $wait = AttemptLimit::waitSeconds(
            $this->attempts->failuresSince($scope, $this->clientHash($scope), $now - AttemptLimit::WINDOW),
            $now,
        );
        if ($wait > 0) {
            $minutes = (int) ceil($wait / 60);
            throw new HttpException(429, sprintf(
                'Too many wrong attempts. Please wait %d %s and try again.',
                $minutes,
                $minutes === 1 ? 'minute' : 'minutes',
            ));
        }
    }

    public function recordFailure(string $scope): void
    {
        $now = time();
        $this->attempts->record($scope, $this->clientHash($scope), $now);
        $this->attempts->deleteOlderThan($now - 24 * 60 * 60);
    }

    private function clientHash(string $scope): string
    {
        return hash('sha256', $scope . '|' . AttemptLimit::network($this->clientIp));
    }
}
