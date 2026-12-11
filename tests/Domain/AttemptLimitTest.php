<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\AttemptLimit;
use PHPUnit\Framework\TestCase;

final class AttemptLimitTest extends TestCase
{
    private const NOW = 1_800_000_000;

    public function testAllowsAttemptsBelowTheLimit(): void
    {
        self::assertSame(0, AttemptLimit::waitSeconds([], self::NOW));
        self::assertSame(0, AttemptLimit::waitSeconds(self::failures(AttemptLimit::LIMIT - 1, 10), self::NOW));
    }

    public function testBlocksAtTheLimitUntilTheOldestCountedFailureLeavesTheWindow(): void
    {
        // Failures 10, 20, 30, 40 and 50 seconds ago: the oldest one leaves the window first.
        $failures = self::failures(AttemptLimit::LIMIT, 10);
        self::assertSame(AttemptLimit::WINDOW - 50, AttemptLimit::waitSeconds($failures, self::NOW));
        self::assertSame(0, AttemptLimit::waitSeconds($failures, self::NOW + AttemptLimit::WINDOW - 50));
    }

    public function testOnlyTheNewestFailuresCountWhenThereAreMoreThanTheLimit(): void
    {
        // Eight failures 60 seconds apart: the wait depends on the 5th newest (300 seconds ago).
        self::assertSame(AttemptLimit::WINDOW - 300, AttemptLimit::waitSeconds(self::failures(8, 60), self::NOW));
    }

    public function testIgnoresFailuresOutsideTheWindow(): void
    {
        $old = array_fill(0, 10, self::NOW - AttemptLimit::WINDOW - 1);
        self::assertSame(0, AttemptLimit::waitSeconds($old, self::NOW));
    }

    public function testNetworkIsTheIpv4AddressOrTheIpv6Slash64(): void
    {
        self::assertSame('203.0.113.7', AttemptLimit::network('203.0.113.7'));
        self::assertSame('2001:db8:1:2::/64', AttemptLimit::network('2001:db8:1:2:aaaa:bbbb:cccc:dddd'));
        self::assertSame(
            AttemptLimit::network('2001:db8:1:2::1'),
            AttemptLimit::network('2001:db8:1:2:ffff::9'),
        );
        self::assertSame('unknown', AttemptLimit::network(''));
        self::assertSame('unknown', AttemptLimit::network('not an ip'));
    }

    /** @return list<int> $count failures, $spacing seconds apart, the newest $spacing seconds ago */
    private static function failures(int $count, int $spacing): array
    {
        return array_map(static fn (int $i): int => self::NOW - $spacing * $i, range(1, $count));
    }
}
