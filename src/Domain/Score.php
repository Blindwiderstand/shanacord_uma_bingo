<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Score
{
    public function __construct(
        public int $squares,
        public int $lines,
        public int $points,
    ) {
    }

    public static function zero(): self
    {
        return new self(0, 0, 0);
    }

    public function add(self $other): self
    {
        return new self(
            $this->squares + $other->squares,
            $this->lines + $other->lines,
            $this->points + $other->points,
        );
    }

    /** @return array{squares: int, lines: int, points: int} */
    public function toArray(): array
    {
        return ['squares' => $this->squares, 'lines' => $this->lines, 'points' => $this->points];
    }
}
