<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Board;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BoardTest extends TestCase
{
    public function testThereAre24ObjectivePositionsWithoutTheCentre(): void
    {
        $positions = Board::objectivePositions();

        self::assertCount(24, $positions);
        self::assertNotContains(12, $positions);
        self::assertSame(0, $positions[0]);
        self::assertSame(24, $positions[23]);
    }

    public function testThereAre12Lines(): void
    {
        $lines = Board::lines();

        self::assertCount(12, $lines);
        self::assertContains([0, 1, 2, 3, 4], $lines);
        self::assertContains([2, 7, 12, 17, 22], $lines);
        self::assertContains([0, 6, 12, 18, 24], $lines);
        self::assertContains([4, 8, 12, 16, 20], $lines);
    }

    public function testEmptyCardScoresNothing(): void
    {
        $score = Board::score([]);

        self::assertSame(0, $score->squares);
        self::assertSame(0, $score->lines);
        self::assertSame(0, $score->points);
    }

    public function testFreeSquareGivesNoPointButCountsForLines(): void
    {
        // Middle row without the centre: 4 squares + 1 line.
        $score = Board::score([10, 11, 13, 14]);

        self::assertSame(4, $score->squares);
        self::assertSame(1, $score->lines);
        self::assertSame(4 + 3, $score->points);
    }

    public function testMarkingTheFreePositionIsIgnored(): void
    {
        self::assertSame(0, Board::score([12])->squares);
    }

    /** @return iterable<string, array{list<int>, int, int}> */
    public static function lineCases(): iterable
    {
        yield 'top row' => [[0, 1, 2, 3, 4], 5, 1];
        yield 'left column' => [[0, 5, 10, 15, 20], 5, 1];
        yield 'diagonal via centre' => [[0, 6, 18, 24], 4, 1];
        yield 'both diagonals' => [[0, 6, 18, 24, 4, 8, 16, 20], 8, 2];
        yield 'top row and left column' => [[0, 1, 2, 3, 4, 5, 10, 15, 20], 9, 2];
        yield 'four of a row is no line' => [[0, 1, 2, 3], 4, 0];
    }

    /** @param list<int> $marked */
    #[DataProvider('lineCases')]
    public function testLines(array $marked, int $squares, int $lines): void
    {
        $score = Board::score($marked);

        self::assertSame($squares, $score->squares);
        self::assertSame($lines, $score->lines);
        self::assertSame($squares + 3 * $lines, $score->points);
    }

    public function testFullCardScores60Points(): void
    {
        $score = Board::score(Board::objectivePositions());

        self::assertSame(24, $score->squares);
        self::assertSame(12, $score->lines);
        self::assertSame(60, $score->points);
    }

    public function testFirstBingoIsOnlyTheStepFromNoLineToALine(): void
    {
        self::assertTrue(Board::isFirstBingo([0, 1, 2, 3], [0, 1, 2, 3, 4]));
        self::assertTrue(Board::isFirstBingo([10, 11, 13], [10, 11, 13, 14]), 'line through the free square');
        self::assertFalse(Board::isFirstBingo([0, 1, 2], [0, 1, 2, 3]), 'no line yet');
        self::assertFalse(Board::isFirstBingo([0, 1, 2, 3, 4], [0, 1, 2, 3, 4, 5]), 'already had a line');
        self::assertFalse(Board::isFirstBingo([0, 1, 2, 3, 4, 5, 10, 15], [0, 1, 2, 3, 4, 5, 10, 15, 20]), 'second line');
        self::assertFalse(Board::isFirstBingo([0, 1, 2, 3, 4], [0, 1, 2, 3]), 'line removed');
    }

    public function testDuplicatePositionsCountOnce(): void
    {
        self::assertSame(1, Board::score([3, 3, 3])->squares);
    }
}
