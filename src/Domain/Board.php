<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * The 5×5 bingo board. Positions run 0–24 row by row; 12 is the free centre square.
 */
final class Board
{
    public const SIZE = 5;
    public const FREE_POSITION = 12;
    public const OBJECTIVE_COUNT = 24;
    public const SQUARE_POINTS = 1;
    public const LINE_POINTS = 3;
    public const RACES_PER_DAY = 20;

    /** @return list<int> All positions except the free centre. */
    public static function objectivePositions(): array
    {
        return array_values(array_filter(
            range(0, self::SIZE * self::SIZE - 1),
            static fn (int $position): bool => $position !== self::FREE_POSITION,
        ));
    }

    public static function isObjectivePosition(int $position): bool
    {
        return $position >= 0 && $position < self::SIZE * self::SIZE && $position !== self::FREE_POSITION;
    }

    /** @return list<list<int>> The 12 lines: 5 rows, 5 columns, 2 diagonals. */
    public static function lines(): array
    {
        $lines = [];
        for ($i = 0; $i < self::SIZE; $i++) {
            $lines[] = range($i * self::SIZE, $i * self::SIZE + self::SIZE - 1);
            $lines[] = range($i, $i + self::SIZE * (self::SIZE - 1), self::SIZE);
        }
        $lines[] = range(0, self::SIZE * self::SIZE - 1, self::SIZE + 1);
        $lines[] = range(self::SIZE - 1, self::SIZE * (self::SIZE - 1), self::SIZE - 1);

        return $lines;
    }

    /**
     * @param list<int> $markedPositions Marked objective positions (the free centre always counts as marked).
     * @return list<list<int>> The completed lines.
     */
    public static function completedLines(array $markedPositions): array
    {
        $marked = array_flip($markedPositions);
        $marked[self::FREE_POSITION] = true;

        return array_values(array_filter(
            self::lines(),
            static function (array $line) use ($marked): bool {
                foreach ($line as $position) {
                    if (!isset($marked[$position])) {
                        return false;
                    }
                }

                return true;
            },
        ));
    }

    /**
     * Whether a change of marks took the board from no completed line to at least one.
     *
     * @param list<int> $markedBefore
     * @param list<int> $markedAfter
     */
    public static function isFirstBingo(array $markedBefore, array $markedAfter): bool
    {
        return self::completedLines($markedBefore) === [] && self::completedLines($markedAfter) !== [];
    }

    /** @param list<int> $markedPositions */
    public static function score(array $markedPositions): Score
    {
        $squares = count(array_unique(array_filter($markedPositions, self::isObjectivePosition(...))));
        $lines = count(self::completedLines($markedPositions));

        return new Score($squares, $lines, $squares * self::SQUARE_POINTS + $lines * self::LINE_POINTS);
    }
}
