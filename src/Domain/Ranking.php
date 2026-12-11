<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Standard competition ranking: equal values share a rank and the next rank skips (1, 1, 1, 4).
 */
final class Ranking
{
    /**
     * @template T
     * @param list<T> $items Items in their tie order (for example sorted by name); ties keep this order.
     * @param callable(T): (int|float) $value
     * @return list<array{rank: int, item: T}>
     */
    public static function rank(array $items, callable $value, bool $higherIsBetter = true): array
    {
        $entries = array_map(static fn (mixed $item): array => ['value' => $value($item), 'item' => $item], $items);

        // usort is stable, so items with equal values keep the order they came in.
        usort($entries, static fn (array $a, array $b): int => $higherIsBetter
            ? $b['value'] <=> $a['value']
            : $a['value'] <=> $b['value']);

        $ranked = [];
        $previousValue = null;
        $rank = 0;
        foreach ($entries as $index => $entry) {
            if ($previousValue === null || $entry['value'] != $previousValue) {
                $rank = $index + 1;
                $previousValue = $entry['value'];
            }
            $ranked[] = ['rank' => $rank, 'item' => $entry['item']];
        }

        return $ranked;
    }
}
