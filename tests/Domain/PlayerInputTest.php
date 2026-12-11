<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\PlayerInput;
use App\Domain\Slug;
use PHPUnit\Framework\TestCase;

final class PlayerInputTest extends TestCase
{
    public function testUsernamesAreLowercaseLettersAndNumbers(): void
    {
        self::assertSame('uni', PlayerInput::normalizeUsername('  Uni '));
        self::assertTrue(PlayerInput::isValidUsername('uni'));
        self::assertTrue(PlayerInput::isValidUsername('uniqai2026'));
        self::assertTrue(PlayerInput::isValidUsername(str_repeat('a', 36)));

        self::assertFalse(PlayerInput::isValidUsername(''));
        self::assertFalse(PlayerInput::isValidUsername('Uni'));
        self::assertFalse(PlayerInput::isValidUsername('uni_qai'));
        self::assertFalse(PlayerInput::isValidUsername('uni qai'));
        self::assertFalse(PlayerInput::isValidUsername('ünï'));
        self::assertFalse(PlayerInput::isValidUsername(str_repeat('a', 37)));
    }

    public function testDisplayNamesAllowCapitalsAndSymbols(): void
    {
        self::assertTrue(PlayerInput::isValidDisplayName('Uni ★ (Team Shana)'));
        self::assertSame('Uni Qai', PlayerInput::normalizeDisplayName("  Uni \t  Qai\n"));
        self::assertSame('Uni', PlayerInput::normalizeDisplayName("U\u{0000}ni\u{200B}"));
        self::assertTrue(PlayerInput::isValidDisplayName(str_repeat('ü', 36)));

        self::assertFalse(PlayerInput::isValidDisplayName(''));
        self::assertFalse(PlayerInput::isValidDisplayName(str_repeat('ü', 37)));
    }

    public function testPinsAreFourDigits(): void
    {
        self::assertTrue(PlayerInput::isValidPin('0420'));
        self::assertFalse(PlayerInput::isValidPin('420'));
        self::assertFalse(PlayerInput::isValidPin('12345'));
        self::assertFalse(PlayerInput::isValidPin('12a4'));
        self::assertFalse(PlayerInput::isValidPin("1234\n"));
    }

    public function testRaces(): void
    {
        self::assertTrue(PlayerInput::isValidRace(1));
        self::assertTrue(PlayerInput::isValidRace(20));
        self::assertFalse(PlayerInput::isValidRace(0));
        self::assertFalse(PlayerInput::isValidRace(21));
    }

    public function testSlugs(): void
    {
        self::assertSame('taurus-cup-2026', Slug::fromName('Taurus Cup 2026!'));
        self::assertSame('gemini-cup', Slug::fromName('  Gemini   Cup  '));
        self::assertSame('meeting', Slug::fromName('★★★'));
    }
}
