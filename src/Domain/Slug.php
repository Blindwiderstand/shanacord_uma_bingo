<?php

declare(strict_types=1);

namespace App\Domain;

final class Slug
{
    /** Slugs that are already used as fixed paths, such as /leaderboard/all. */
    private const RESERVED = ['all'];

    public static function isReserved(string $slug): bool
    {
        return in_array($slug, self::RESERVED, true);
    }

    /** "Taurus Cup 2026!" becomes "taurus-cup-2026". */
    public static function fromName(string $name): string
    {
        $ascii = $name;
        if (function_exists('transliterator_transliterate')) {
            $ascii = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $name);
        }
        $slug = strtolower($ascii);
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        $slug = substr($slug, 0, 100);

        return rtrim($slug, '-') !== '' ? rtrim($slug, '-') : 'meeting';
    }
}
