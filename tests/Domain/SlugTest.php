<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Slug;
use PHPUnit\Framework\TestCase;

final class SlugTest extends TestCase
{
    public function testTurnsNamesIntoUrlFriendlySlugs(): void
    {
        self::assertSame('taurus-cup-2026', Slug::fromName('Taurus Cup 2026!'));
        self::assertSame('meeting', Slug::fromName('★★★'));
    }

    public function testAllIsReservedForTheAllMeetingsLeaderboard(): void
    {
        self::assertTrue(Slug::isReserved(Slug::fromName('All')));
        self::assertFalse(Slug::isReserved('all-stars'));
    }
}
