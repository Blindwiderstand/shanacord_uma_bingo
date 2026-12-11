<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Normalising and validating what players type in.
 */
final class PlayerInput
{
    public const NAME_MAX_LENGTH = 36;

    public static function normalizeUsername(string $username): string
    {
        return strtolower(trim($username));
    }

    public static function isValidUsername(string $username): bool
    {
        return (bool) preg_match('/^[a-z0-9]{1,' . self::NAME_MAX_LENGTH . '}$/D', $username);
    }

    /** Trim, remove control characters and squeeze whitespace. Returns '' when nothing usable is left. */
    public static function normalizeDisplayName(string $displayName): string
    {
        $clean = (string) preg_replace('/[\p{C}]+/u', '', $displayName);
        $clean = (string) preg_replace('/\s+/u', ' ', $clean);

        return trim($clean);
    }

    public static function isValidDisplayName(string $displayName): bool
    {
        if ($displayName === '' || !mb_check_encoding($displayName, 'UTF-8')) {
            return false;
        }

        return mb_strlen($displayName) <= self::NAME_MAX_LENGTH;
    }

    public static function isValidPin(string $pin): bool
    {
        return (bool) preg_match('/^[0-9]{4}$/D', $pin);
    }

    public static function isValidRace(int $race): bool
    {
        return $race >= 1 && $race <= Board::RACES_PER_DAY;
    }
}
