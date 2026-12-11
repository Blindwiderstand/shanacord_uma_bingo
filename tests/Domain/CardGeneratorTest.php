<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Board;
use App\Domain\CardGenerator;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class CardGeneratorTest extends TestCase
{
    public function testEveryCardHoldsAll24ObjectivesOnce(): void
    {
        $cells = (new CardGenerator())->generate();

        self::assertSame(Board::objectivePositions(), array_keys($cells));
        $numbers = array_values($cells);
        sort($numbers);
        self::assertSame(range(1, 24), $numbers);
    }

    public function testLayoutsDiffer(): void
    {
        $first = (new CardGenerator(new Randomizer(new Mt19937(1))))->generate();
        $second = (new CardGenerator(new Randomizer(new Mt19937(2))))->generate();

        self::assertNotSame($first, $second);
    }
}
