<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Board;
use App\Repository\DayRepository;
use App\Repository\MeetingRepository;

/**
 * What players can play right now: the days of the newest meeting, while it is open.
 * Every day that has all 24 images and isn't closed for card creation can get cards, so a new
 * day can be opened before the previous one ends and late players can still get a card for the
 * earlier day until the admin closes it.
 */
final class CurrentRound
{
    /** @var array{meeting: array<string, mixed>|null, day: array<string, mixed>|null, playableDays: list<array<string, mixed>>, locked: bool}|null */
    private ?array $round = null;

    public function __construct(
        private readonly MeetingRepository $meetings,
        private readonly DayRepository $days,
    ) {
    }

    /**
     * meeting: the newest meeting; day: its latest day; playableDays: days that can get cards, newest first.
     *
     * @return array{meeting: array<string, mixed>|null, day: array<string, mixed>|null, playableDays: list<array<string, mixed>>, locked: bool}
     */
    public function get(): array
    {
        if ($this->round !== null) {
            return $this->round;
        }

        $meeting = $this->meetings->newest();
        $days = $meeting === null ? [] : $this->days->forMeeting((int) $meeting['id']);
        $locked = $meeting !== null && (bool) $meeting['is_locked'];

        $playable = $locked ? [] : array_values(array_filter(
            $days,
            static fn (array $day): bool => self::isReady($day) && !(bool) $day['cards_closed'],
        ));

        return $this->round = [
            'meeting' => $meeting,
            'day' => $days === [] ? null : $days[array_key_last($days)],
            'playableDays' => array_reverse($playable),
            'locked' => $locked,
        ];
    }

    /** A day is ready once all 24 objectives have an image. @param array<string, mixed> $day From DayRepository::forMeeting(). */
    public static function isReady(array $day): bool
    {
        return (int) $day['image_count'] === Board::OBJECTIVE_COUNT;
    }

    /** @return array<string, mixed>|null The day, if cards can be generated for it right now. */
    public function playableDay(int $dayId): ?array
    {
        foreach ($this->get()['playableDays'] as $day) {
            if ((int) $day['id'] === $dayId) {
                return $day;
            }
        }

        return null;
    }
}
