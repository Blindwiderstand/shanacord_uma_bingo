<?php

declare(strict_types=1);

namespace App\Domain;

use Random\Randomizer;

/**
 * Places the day's 24 objectives randomly on the board. Every card contains all 24; only the layout differs.
 */
final class CardGenerator
{
    public function __construct(private readonly Randomizer $randomizer = new Randomizer())
    {
    }

    /** @return array<int, int> position => objective number */
    public function generate(): array
    {
        $numbers = $this->randomizer->shuffleArray(range(1, Board::OBJECTIVE_COUNT));

        return array_combine(Board::objectivePositions(), $numbers);
    }
}
