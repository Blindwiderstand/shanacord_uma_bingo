<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Slug;
use PDO;

/**
 * @phpstan-type Meeting array{id: int, slug: string, name: string, rules_url: ?string, is_locked: int, created_at: string}
 */
final class MeetingRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> Newest first, with the number of days and cards. */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT m.*,
                    (SELECT COUNT(*) FROM days d WHERE d.meeting_id = m.id) AS day_count,
                    (SELECT COUNT(*) FROM cards c JOIN days d ON d.id = c.day_id WHERE d.meeting_id = m.id) AS card_count
             FROM meetings m
             ORDER BY m.id DESC'
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM meetings WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM meetings WHERE slug = ?');
        $statement->execute([$slug]);

        return $statement->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function newest(): ?array
    {
        $row = $this->pdo->query('SELECT * FROM meetings ORDER BY id DESC LIMIT 1')->fetch();

        return $row ?: null;
    }

    public function create(string $name, ?string $rulesUrl): int
    {
        $statement = $this->pdo->prepare('INSERT INTO meetings (slug, name, rules_url) VALUES (?, ?, ?)');
        $statement->execute([$this->uniqueSlug($name), $name, $rulesUrl]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, ?string $rulesUrl): void
    {
        $statement = $this->pdo->prepare('UPDATE meetings SET name = ?, rules_url = ? WHERE id = ?');
        $statement->execute([$name, $rulesUrl, $id]);
    }

    public function setLocked(int $id, bool $locked): void
    {
        $statement = $this->pdo->prepare('UPDATE meetings SET is_locked = ? WHERE id = ?');
        $statement->execute([$locked ? 1 : 0, $id]);
    }

    /**
     * Image files used by the meeting's objectives and free spaces (other meetings may share some of them).
     *
     * @return list<string>
     */
    public function imageFiles(int $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT o.image_file AS file FROM objectives o JOIN days d ON d.id = o.day_id
             WHERE d.meeting_id = ? AND o.image_file IS NOT NULL
             UNION
             SELECT d.free_image_file AS file FROM days d
             WHERE d.meeting_id = ? AND d.free_image_file IS NOT NULL'
        );
        $statement->execute([$id, $id]);

        return array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Deletes the meeting; its days, objectives and cards go with it (ON DELETE CASCADE). */
    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM meetings WHERE id = ?');
        $statement->execute([$id]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Slug::fromName($name);
        $slug = $base;
        $statement = $this->pdo->prepare('SELECT 1 FROM meetings WHERE slug = ?');
        for ($suffix = 2; ; $suffix++) {
            $statement->execute([$slug]);
            if ($statement->fetchColumn() === false && !Slug::isReserved($slug)) {
                return $slug;
            }
            $slug = $base . '-' . $suffix;
        }
    }
}
