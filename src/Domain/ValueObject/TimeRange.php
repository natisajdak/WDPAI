<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Przedział czasu [start, end): koniec nie należy do przedziału, więc 8:00–16:00 i 16:00–20:00 się nie nakładają.
 * Ta sama semantyka co tstzrange(..., '[)') w ograniczeniach EXCLUDE bazy.
 */
final class TimeRange
{
    public function __construct(
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end,
    ) {
        if ($end <= $start) {
            throw new InvalidArgumentException('Koniec przedziału musi być późniejszy niż początek.');
        }
    }

    /**
     * Cała doba od północy do północy w strefie czasowej daty.
     */
    public static function day(DateTimeImmutable $day): self
    {
        $start = $day->setTime(0, 0);

        return new self($start, $start->modify('+1 day'));
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function durationMinutes(): int
    {
        return intdiv($this->end->getTimestamp() - $this->start->getTimestamp(), 60);
    }

    /**
     * Część wspólna z innym przedziałem, np. rezerwacja przycięta do jednego dnia na osi dostępności.
     */
    public function clipTo(self $window): ?self
    {
        if (!$this->overlaps($window)) {
            return null;
        }

        return new self(max($this->start, $window->start), min($this->end, $window->end));
    }
}
