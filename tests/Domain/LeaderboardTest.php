<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\CardResult;
use App\Domain\Leaderboard;
use App\Domain\Score;
use PHPUnit\Framework\TestCase;

final class LeaderboardTest extends TestCase
{
    public function testMeetingPointsAddUpDaysAndShareRanks(): void
    {
        $results = [
            self::cardResult(1, 'Uni', 1, 1, 10, null),
            self::cardResult(1, 'Uni', 1, 2, 20, null),
            self::cardResult(2, 'Bob', 1, 1, 30, null),
            self::cardResult(3, 'Ann', 1, 1, 5, null),
        ];

        $rows = Leaderboard::meetingPoints($results);

        self::assertSame(['Bob', 'Uni', 'Ann'], self::names($rows));
        self::assertSame([1, 1, 3], array_column($rows, 'rank'));
        self::assertSame(30, $rows[1]['total']->points);
        self::assertSame(10, $rows[1]['days'][1]->points);
        self::assertSame(20, $rows[1]['days'][2]->points);
        self::assertArrayNotHasKey(2, $rows[0]['days']);
    }

    public function testTiedPlayersAreSortedByName(): void
    {
        $rows = Leaderboard::meetingPoints([
            self::cardResult(1, 'zed', 1, 1, 7, null),
            self::cardResult(2, 'Amy', 1, 1, 7, null),
        ]);

        self::assertSame(['Amy', 'zed'], self::names($rows));
        self::assertSame([1, 1], array_column($rows, 'rank'));
    }

    public function testOverallCountsMeetingsAndDays(): void
    {
        $rows = Leaderboard::overallPoints([
            self::cardResult(1, 'Uni', 1, 1, 10, null),
            self::cardResult(1, 'Uni', 1, 2, 10, null),
            self::cardResult(1, 'Uni', 2, 1, 10, null),
        ]);

        self::assertCount(1, $rows);
        self::assertSame(30, $rows[0]['total']->points);
        self::assertSame(2, $rows[0]['meetings']);
        self::assertSame(3, $rows[0]['days']);
    }

    public function testFastestBingoUsesTheLowestRace(): void
    {
        $rows = Leaderboard::fastestBingo([
            self::cardResult(1, 'Uni', 1, 1, 0, 12),
            self::cardResult(1, 'Uni', 1, 2, 0, 4),
            self::cardResult(2, 'Bob', 1, 1, 0, 4),
            self::cardResult(3, 'Ann', 1, 1, 0, null),
        ]);

        self::assertSame(['Bob', 'Uni'], self::names($rows));
        self::assertSame([1, 1], array_column($rows, 'rank'));
        self::assertSame([4, 4], array_column($rows, 'race'));
    }

    public function testAverageSkipsDaysWithoutBingo(): void
    {
        $rows = Leaderboard::averageBingo([
            self::cardResult(1, 'Uni', 1, 1, 0, 10),
            self::cardResult(1, 'Uni', 1, 2, 0, null),
            self::cardResult(1, 'Uni', 1, 3, 0, 5),
            self::cardResult(2, 'Bob', 1, 1, 0, 8),
        ]);

        self::assertSame(['Uni', 'Bob'], self::names($rows));
        self::assertSame(7.5, $rows[0]['average']);
        self::assertSame(2, $rows[0]['count']);
        self::assertSame([1, 2], array_column($rows, 'rank'));
    }

    public function testEqualAveragesShareARank(): void
    {
        $rows = Leaderboard::averageBingo([
            self::cardResult(1, 'A', 1, 1, 0, 1),
            self::cardResult(1, 'A', 1, 2, 0, 2),
            self::cardResult(2, 'B', 1, 1, 0, 2),
            self::cardResult(2, 'B', 1, 2, 0, 1),
        ]);

        self::assertSame([1, 1], array_column($rows, 'rank'));
    }

    private static function cardResult(int $playerId, string $name, int $meetingId, int $day, int $points, ?int $race): CardResult
    {
        return new CardResult($playerId, strtolower($name), $name, $meetingId, $day, $race, new Score($points, 0, $points));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<string>
     */
    private static function names(array $rows): array
    {
        return array_map(static fn (array $row): string => $row['player']['displayName'], $rows);
    }
}
