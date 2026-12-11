<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Wrong PINs and admin passwords per client (hashed), used by LoginThrottle.
 * Times are stored in UTC, so daylight saving changes don't affect the counting.
 */
final class LoginAttemptRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<int> Unix timestamps of wrong attempts since $since */
    public function failuresSince(string $scope, string $clientHash, int $since): array
    {
        $statement = $this->pdo->prepare(
            'SELECT attempted_at FROM login_attempts WHERE scope = ? AND client_hash = ? AND attempted_at > ?'
        );
        $statement->execute([$scope, $clientHash, gmdate('Y-m-d H:i:s', $since)]);

        return array_map(static fn (mixed $value): int => (int) strtotime((string) $value . ' UTC'), $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function record(string $scope, string $clientHash, int $at): void
    {
        $statement = $this->pdo->prepare('INSERT INTO login_attempts (scope, client_hash, attempted_at) VALUES (?, ?, ?)');
        $statement->execute([$scope, $clientHash, gmdate('Y-m-d H:i:s', $at)]);
    }

    public function deleteOlderThan(int $before): void
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?');
        $statement->execute([gmdate('Y-m-d H:i:s', $before)]);
    }
}
