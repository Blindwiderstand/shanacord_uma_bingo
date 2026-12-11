<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * "Remember this device" tokens. Only SHA-256 hashes of the cookie values are stored.
 */
final class DeviceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $playerId, string $tokenHash): void
    {
        $statement = $this->pdo->prepare('INSERT INTO player_devices (player_id, token_hash) VALUES (?, ?)');
        $statement->execute([$playerId, $tokenHash]);
    }

    /** @return array<string, mixed>|null The player this token belongs to. */
    public function findPlayer(string $tokenHash): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.*, d.id AS device_id, d.last_used_at
             FROM player_devices d
             JOIN players p ON p.id = d.player_id
             WHERE d.token_hash = ?'
        );
        $statement->execute([$tokenHash]);
        $row = $statement->fetch();
        if (!$row) {
            return null;
        }

        // Update "last used" at most once a day, to avoid a write on every request.
        if (strtotime((string) $row['last_used_at'] . ' UTC') < time() - 86400) {
            $touch = $this->pdo->prepare('UPDATE player_devices SET last_used_at = CURRENT_TIMESTAMP WHERE id = ?');
            $touch->execute([$row['device_id']]);
        }
        unset($row['device_id'], $row['last_used_at']);

        return $row;
    }

    public function delete(string $tokenHash): void
    {
        $statement = $this->pdo->prepare('DELETE FROM player_devices WHERE token_hash = ?');
        $statement->execute([$tokenHash]);
    }

    public function deleteForPlayer(int $playerId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM player_devices WHERE player_id = ?');
        $statement->execute([$playerId]);
    }
}
