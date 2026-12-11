<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * One card's outcome, as used by leaderboards.
 */
final readonly class CardResult
{
    public function __construct(
        public int $playerId,
        public string $username,
        public string $displayName,
        public int $meetingId,
        public int $dayNumber,
        public ?int $firstBingoRace,
        public Score $score,
    ) {
    }
}
