<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Builds the leaderboards from card results. Ties are never broken: equal values share a rank.
 *
 * @phpstan-type PlayerRef array{id: int, username: string, displayName: string}
 */
final class Leaderboard
{
    /**
     * Points leaderboard for one meeting, with a breakdown per day.
     *
     * @param list<CardResult> $results Results of one meeting.
     * @return list<array{rank: int, player: array{id: int, username: string, displayName: string}, days: array<int, Score>, total: Score}>
     */
    public static function meetingPoints(array $results): array
    {
        $players = [];
        foreach ($results as $result) {
            $entry = $players[$result->playerId] ?? [
                'player' => self::playerRef($result),
                'days' => [],
                'total' => Score::zero(),
            ];
            $entry['days'][$result->dayNumber] = $result->score;
            $entry['total'] = $entry['total']->add($result->score);
            $players[$result->playerId] = $entry;
        }

        return self::flatten(Ranking::rank(
            self::sortedByName(array_values($players)),
            static fn (array $entry): int => $entry['total']->points,
        ));
    }

    /**
     * Points leaderboard across all meetings.
     *
     * @param list<CardResult> $results
     * @return list<array{rank: int, player: array{id: int, username: string, displayName: string}, total: Score, meetings: int, days: int}>
     */
    public static function overallPoints(array $results): array
    {
        $players = [];
        foreach ($results as $result) {
            $entry = $players[$result->playerId] ?? [
                'player' => self::playerRef($result),
                'total' => Score::zero(),
                'meetingIds' => [],
                'days' => 0,
            ];
            $entry['total'] = $entry['total']->add($result->score);
            $entry['meetingIds'][$result->meetingId] = true;
            $entry['days']++;
            $players[$result->playerId] = $entry;
        }

        $entries = array_map(static function (array $entry): array {
            $entry['meetings'] = count($entry['meetingIds']);
            unset($entry['meetingIds']);

            return $entry;
        }, array_values($players));

        return self::flatten(Ranking::rank(
            self::sortedByName($entries),
            static fn (array $entry): int => $entry['total']->points,
        ));
    }

    /**
     * Fastest single first bingo (lowest race number). Players who never set a race are left out.
     *
     * @param list<CardResult> $results
     * @return list<array{rank: int, player: array{id: int, username: string, displayName: string}, race: int}>
     */
    public static function fastestBingo(array $results): array
    {
        $players = [];
        foreach ($results as $result) {
            if ($result->firstBingoRace === null) {
                continue;
            }
            $current = $players[$result->playerId]['race'] ?? PHP_INT_MAX;
            $players[$result->playerId] = [
                'player' => self::playerRef($result),
                'race' => min($current, $result->firstBingoRace),
            ];
        }

        return self::flatten(Ranking::rank(
            self::sortedByName(array_values($players)),
            static fn (array $entry): int => $entry['race'],
            false,
        ));
    }

    /**
     * Average first-bingo race. Days without a race set are skipped.
     *
     * @param list<CardResult> $results
     * @return list<array{rank: int, player: array{id: int, username: string, displayName: string}, average: float, count: int}>
     */
    public static function averageBingo(array $results): array
    {
        $players = [];
        foreach ($results as $result) {
            if ($result->firstBingoRace === null) {
                continue;
            }
            $entry = $players[$result->playerId] ?? ['player' => self::playerRef($result), 'sum' => 0, 'count' => 0];
            $entry['sum'] += $result->firstBingoRace;
            $entry['count']++;
            $players[$result->playerId] = $entry;
        }

        $entries = array_map(static fn (array $entry): array => [
            'player' => $entry['player'],
            // Rounded so that equal averages compare as equal (and share a rank).
            'average' => round($entry['sum'] / $entry['count'], 4),
            'count' => $entry['count'],
        ], array_values($players));

        return self::flatten(Ranking::rank(
            self::sortedByName($entries),
            static fn (array $entry): float => $entry['average'],
            false,
        ));
    }

    /** @return array{id: int, username: string, displayName: string} */
    private static function playerRef(CardResult $result): array
    {
        return ['id' => $result->playerId, 'username' => $result->username, 'displayName' => $result->displayName];
    }

    /**
     * @param list<array<string, mixed>> $entries
     * @return list<array<string, mixed>>
     */
    private static function sortedByName(array $entries): array
    {
        usort($entries, static fn (array $a, array $b): int => strcasecmp(
            $a['player']['displayName'],
            $b['player']['displayName'],
        ));

        return $entries;
    }

    /**
     * @param list<array{rank: int, item: array<string, mixed>}> $ranked
     * @return list<array<string, mixed>>
     */
    private static function flatten(array $ranked): array
    {
        return array_map(static fn (array $row): array => ['rank' => $row['rank']] + $row['item'], $ranked);
    }
}
