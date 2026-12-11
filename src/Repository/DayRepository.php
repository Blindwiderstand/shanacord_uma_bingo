<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Board;
use PDO;
use Throwable;

final class DayRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> Days of a meeting in order, with how many objectives have an image. */
    public function forMeeting(int $meetingId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT d.*,
                    (SELECT COUNT(*) FROM objectives o WHERE o.day_id = d.id AND o.image_file IS NOT NULL) AS image_count,
                    (SELECT COUNT(*) FROM cards c WHERE c.day_id = d.id) AS card_count
             FROM days d
             WHERE d.meeting_id = ?
             ORDER BY d.day_number'
        );
        $statement->execute([$meetingId]);

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|null The day together with its meeting's details. */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT d.*, m.name AS meeting_name, m.slug AS meeting_slug, m.is_locked, m.rules_url
             FROM days d
             JOIN meetings m ON m.id = d.meeting_id
             WHERE d.id = ?'
        );
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    /** The latest day of a meeting. @return array<string, mixed>|null */
    public function latestOfMeeting(int $meetingId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM days WHERE meeting_id = ? ORDER BY day_number DESC LIMIT 1'
        );
        $statement->execute([$meetingId]);
        $id = $statement->fetchColumn();

        return $id === false ? null : $this->find((int) $id);
    }

    /** A day can be played once all 24 objectives have an image. */
    public function isReady(int $dayId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM objectives WHERE day_id = ? AND image_file IS NOT NULL'
        );
        $statement->execute([$dayId]);

        return (int) $statement->fetchColumn() === Board::OBJECTIVE_COUNT;
    }

    /** Create the next day of a meeting with its 24 objectives, optionally copied from the previous day. */
    public function create(int $meetingId, bool $copyPrevious): int
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'SELECT COALESCE(MAX(day_number), 0) FROM days WHERE meeting_id = ? FOR UPDATE'
            );
            $statement->execute([$meetingId]);
            $dayNumber = (int) $statement->fetchColumn() + 1;

            $insert = $this->pdo->prepare('INSERT INTO days (meeting_id, day_number) VALUES (?, ?)');
            $insert->execute([$meetingId, $dayNumber]);
            $dayId = (int) $this->pdo->lastInsertId();

            $objective = $this->pdo->prepare('INSERT INTO objectives (day_id, number, name) VALUES (?, ?, ?)');
            for ($number = 1; $number <= Board::OBJECTIVE_COUNT; $number++) {
                $objective->execute([$dayId, $number, '']);
            }

            if ($copyPrevious && $dayNumber > 1) {
                $this->copyObjectives($meetingId, $dayNumber - 1, $dayId);
            }

            $this->pdo->commit();

            return $dayId;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * Overwrite a day's objective names and images with the previous day's.
     * Returns false when there is no previous day.
     */
    public function copyFromPreviousDay(int $dayId): bool
    {
        $day = $this->find($dayId);
        if ($day === null || (int) $day['day_number'] <= 1) {
            return false;
        }
        $this->copyObjectives((int) $day['meeting_id'], (int) $day['day_number'] - 1, $dayId);

        return true;
    }

    private function copyObjectives(int $meetingId, int $fromDayNumber, int $toDayId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE objectives target
             JOIN days source_day ON source_day.meeting_id = ? AND source_day.day_number = ?
             JOIN objectives source ON source.day_id = source_day.id AND source.number = target.number
             SET target.name = source.name, target.image_file = source.image_file
             WHERE target.day_id = ?'
        );
        $statement->execute([$meetingId, $fromDayNumber, $toDayId]);

        $freeImage = $this->pdo->prepare(
            'UPDATE days target
             JOIN days source ON source.meeting_id = ? AND source.day_number = ?
             SET target.free_image_file = source.free_image_file
             WHERE target.id = ?'
        );
        $freeImage->execute([$meetingId, $fromDayNumber, $toDayId]);
    }

    /** Close or reopen card creation for one day. */
    public function setCardsClosed(int $dayId, bool $closed): void
    {
        $statement = $this->pdo->prepare('UPDATE days SET cards_closed = ? WHERE id = ?');
        $statement->execute([$closed ? 1 : 0, $dayId]);
    }

    /** Set or remove (null) the image of the free centre square. */
    public function setFreeImage(int $dayId, ?string $imageFile): void
    {
        $statement = $this->pdo->prepare('UPDATE days SET free_image_file = ? WHERE id = ?');
        $statement->execute([$imageFile, $dayId]);
    }
}
