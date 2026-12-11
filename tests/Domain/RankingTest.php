<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Ranking;
use PHPUnit\Framework\TestCase;

final class RankingTest extends TestCase
{
    public function testTiesShareARankAndTheNextRankSkips(): void
    {
        $ranked = Ranking::rank(
            [['n' => 'a', 'v' => 10], ['n' => 'b', 'v' => 30], ['n' => 'c', 'v' => 30], ['n' => 'd', 'v' => 30], ['n' => 'e', 'v' => 5]],
            static fn (array $item): int => $item['v'],
        );

        self::assertSame(
            [[1, 'b'], [1, 'c'], [1, 'd'], [4, 'a'], [5, 'e']],
            array_map(static fn (array $row): array => [$row['rank'], $row['item']['n']], $ranked),
        );
    }

    public function testLowerIsBetter(): void
    {
        $ranked = Ranking::rank([3, 1, 2, 1], static fn (int $value): int => $value, false);

        self::assertSame([1, 1, 3, 4], array_column($ranked, 'rank'));
        self::assertSame([1, 1, 2, 3], array_column($ranked, 'item'));
    }

    public function testEmptyList(): void
    {
        self::assertSame([], Ranking::rank([], static fn (int $value): int => $value));
    }
}
