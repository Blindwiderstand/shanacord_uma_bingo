<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class ObjectiveRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<int, array<string, mixed>> number => objective */
    public function forDay(int $dayId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM objectives WHERE day_id = ? ORDER BY number');
        $statement->execute([$dayId]);

        $objectives = [];
        foreach ($statement->fetchAll() as $row) {
            $objectives[(int) $row['number']] = $row;
        }

        return $objectives;
    }

    /** @return array<string, mixed>|null */
    public function find(int $dayId, int $number): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM objectives WHERE day_id = ? AND number = ?');
        $statement->execute([$dayId, $number]);

        return $statement->fetch() ?: null;
    }

    public function updateName(int $dayId, int $number, string $name): void
    {
        $statement = $this->pdo->prepare('UPDATE objectives SET name = ? WHERE day_id = ? AND number = ?');
        $statement->execute([$name, $dayId, $number]);
    }

    public function updateImage(int $dayId, int $number, string $imageFile): void
    {
        $statement = $this->pdo->prepare('UPDATE objectives SET image_file = ? WHERE day_id = ? AND number = ?');
        $statement->execute([$imageFile, $dayId, $number]);
    }

    /**
     * Several days can share one image file (after copying), so check before deleting a file.
     * Covers objective images and free-square images.
     */
    public function isImageInUse(string $imageFile): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM objectives WHERE image_file = ?
             UNION ALL
             SELECT 1 FROM days WHERE free_image_file = ?
             LIMIT 1'
        );
        $statement->execute([$imageFile, $imageFile]);

        return $statement->fetchColumn() !== false;
    }
}
