<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class PlayerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM players WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByUsername(string $username): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM players WHERE username = ?');
        $statement->execute([$username]);

        return $statement->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> With the number of cards per player, sorted by username. */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT p.id, p.username, p.display_name, p.created_at,
                    (SELECT COUNT(*) FROM cards c WHERE c.player_id = p.id) AS card_count
             FROM players p
             ORDER BY p.username'
        )->fetchAll();
    }

    public function create(string $username, string $displayName, string $pinHash): int
    {
        $statement = $this->pdo->prepare('INSERT INTO players (username, display_name, pin_hash) VALUES (?, ?, ?)');
        $statement->execute([$username, $displayName, $pinHash]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateDisplayName(int $id, string $displayName): void
    {
        $statement = $this->pdo->prepare('UPDATE players SET display_name = ? WHERE id = ?');
        $statement->execute([$displayName, $id]);
    }

    public function updatePinHash(int $id, string $pinHash): void
    {
        $statement = $this->pdo->prepare('UPDATE players SET pin_hash = ? WHERE id = ?');
        $statement->execute([$pinHash, $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM players WHERE id = ?');
        $statement->execute([$id]);
    }
}
