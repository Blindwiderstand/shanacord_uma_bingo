<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Board;
use App\Domain\CardResult;
use PDO;
use Throwable;

final class CardRepository
{
    private const CARD_SELECT =
        'SELECT c.*, p.username, p.display_name,
                d.day_number, d.meeting_id, d.free_image_file,
                m.name AS meeting_name, m.slug AS meeting_slug, m.is_locked, m.rules_url
         FROM cards c
         JOIN players p ON p.id = c.player_id
         JOIN days d ON d.id = c.day_id
         JOIN meetings m ON m.id = d.meeting_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<int, int> $cells position => objective number
     * @return string The new card's public ID.
     */
    public function create(int $playerId, int $dayId, array $cells): string
    {
        $publicId = bin2hex(random_bytes(8));

        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare('INSERT INTO cards (public_id, player_id, day_id) VALUES (?, ?, ?)');
            $statement->execute([$publicId, $playerId, $dayId]);
            $this->insertCells((int) $this->pdo->lastInsertId(), $cells);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        return $publicId;
    }

    /** @return array<string, mixed>|null */
    public function findByPublicId(string $publicId): ?array
    {
        $statement = $this->pdo->prepare(self::CARD_SELECT . ' WHERE c.public_id = ?');
        $statement->execute([$publicId]);

        return $statement->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findForPlayerAndDay(int $playerId, int $dayId): ?array
    {
        $statement = $this->pdo->prepare(self::CARD_SELECT . ' WHERE c.player_id = ? AND c.day_id = ?');
        $statement->execute([$playerId, $dayId]);

        return $statement->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> A player's cards, newest meeting and day first, with marked positions. */
    public function forPlayer(int $playerId): array
    {
        $statement = $this->pdo->prepare(
            self::CARD_SELECT . ' WHERE c.player_id = ? ORDER BY m.id DESC, d.day_number DESC'
        );
        $statement->execute([$playerId]);
        $cards = $statement->fetchAll();

        $marked = $this->markedPositionsForCards(array_map(static fn (array $c): int => (int) $c['id'], $cards));
        return array_map(static function (array $card) use ($marked): array {
            $card['marked_positions'] = $marked[(int) $card['id']] ?? [];

            return $card;
        }, $cards);
    }

    /** @return array<int, array{objective_number: int, marked: bool}> position => cell */
    public function cells(int $cardId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT position, objective_number, marked FROM card_cells WHERE card_id = ? ORDER BY position'
        );
        $statement->execute([$cardId]);

        $cells = [];
        foreach ($statement->fetchAll() as $row) {
            $cells[(int) $row['position']] = [
                'objective_number' => (int) $row['objective_number'],
                'marked' => (bool) $row['marked'],
            ];
        }

        return $cells;
    }

    public function setMarked(int $cardId, int $position, bool $marked): void
    {
        $statement = $this->pdo->prepare('UPDATE card_cells SET marked = ? WHERE card_id = ? AND position = ?');
        $statement->execute([$marked ? 1 : 0, $cardId, $position]);
    }

    public function setFirstBingoRace(int $cardId, ?int $race): void
    {
        $statement = $this->pdo->prepare('UPDATE cards SET first_bingo_race = ? WHERE id = ?');
        $statement->execute([$race, $cardId]);
    }

    /**
     * New layout for an existing card: all marks and the first-bingo race are reset.
     *
     * @param array<int, int> $cells position => objective number
     */
    public function reroll(int $cardId, array $cells): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM card_cells WHERE card_id = ?')->execute([$cardId]);
            $this->insertCells($cardId, $cells);
            $this->pdo->prepare('UPDATE cards SET first_bingo_race = NULL WHERE id = ?')->execute([$cardId]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function delete(int $cardId): void
    {
        $this->pdo->prepare('DELETE FROM cards WHERE id = ?')->execute([$cardId]);
    }

    /**
     * Results of every card, for leaderboards.
     *
     * @return list<CardResult>
     */
    public function results(?int $meetingId = null): array
    {
        $sql = 'SELECT c.id, c.player_id, p.username, p.display_name, d.meeting_id, d.day_number, c.first_bingo_race
                FROM cards c
                JOIN players p ON p.id = c.player_id
                JOIN days d ON d.id = c.day_id';
        $params = [];
        if ($meetingId !== null) {
            $sql .= ' WHERE d.meeting_id = ?';
            $params[] = $meetingId;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $cards = $statement->fetchAll();

        $marked = $this->markedPositionsForCards(array_map(static fn (array $c): int => (int) $c['id'], $cards));

        return array_map(static fn (array $card): CardResult => new CardResult(
            (int) $card['player_id'],
            (string) $card['username'],
            (string) $card['display_name'],
            (int) $card['meeting_id'],
            (int) $card['day_number'],
            $card['first_bingo_race'] === null ? null : (int) $card['first_bingo_race'],
            Board::score($marked[(int) $card['id']] ?? []),
        ), $cards);
    }

    /**
     * How often each objective was marked, per day of a meeting.
     *
     * @return list<array{day_number: int, objective_number: int, marked_count: int, card_count: int}>
     */
    public function objectiveStatistics(int $meetingId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT d.day_number, cc.objective_number, SUM(cc.marked) AS marked_count, COUNT(*) AS card_count
             FROM card_cells cc
             JOIN cards c ON c.id = cc.card_id
             JOIN days d ON d.id = c.day_id
             WHERE d.meeting_id = ?
             GROUP BY d.day_number, cc.objective_number
             ORDER BY d.day_number, cc.objective_number'
        );
        $statement->execute([$meetingId]);

        return array_map(static fn (array $row): array => [
            'day_number' => (int) $row['day_number'],
            'objective_number' => (int) $row['objective_number'],
            'marked_count' => (int) $row['marked_count'],
            'card_count' => (int) $row['card_count'],
        ], $statement->fetchAll());
    }

    /**
     * @param list<int> $cardIds
     * @return array<int, list<int>> card ID => marked positions
     */
    private function markedPositionsForCards(array $cardIds): array
    {
        if ($cardIds === []) {
            return [];
        }
        $marked = [];
        foreach (array_chunk($cardIds, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $statement = $this->pdo->prepare(
                "SELECT card_id, position FROM card_cells WHERE marked = 1 AND card_id IN ({$placeholders})"
            );
            $statement->execute($chunk);
            foreach ($statement->fetchAll() as $row) {
                $marked[(int) $row['card_id']][] = (int) $row['position'];
            }
        }

        return $marked;
    }

    /** @param array<int, int> $cells position => objective number */
    private function insertCells(int $cardId, array $cells): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO card_cells (card_id, position, objective_number) VALUES (?, ?, ?)'
        );
        foreach ($cells as $position => $number) {
            $statement->execute([$cardId, $position, $number]);
        }
    }
}
