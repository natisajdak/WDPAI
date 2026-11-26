<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\ValueObject\TimeRange;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TimeRangeTest extends TestCase
{
    public function testOverlappingRanges(): void
    {
        self::assertTrue($this->range('08:00', '16:00')->overlaps($this->range('15:00', '18:00')));
        self::assertTrue($this->range('08:00', '16:00')->overlaps($this->range('10:00', '11:00')));
    }

    public function testTouchingRangesDoNotOverlap(): void
    {
        self::assertFalse($this->range('08:00', '16:00')->overlaps($this->range('16:00', '20:00')));
        self::assertFalse($this->range('16:00', '20:00')->overlaps($this->range('08:00', '16:00')));
    }

    public function testRejectsEmptyOrReversedRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->range('10:00', '10:00');
    }

    public function testDurationInMinutes(): void
    {
        self::assertSame(450, $this->range('08:00', '15:30')->durationMinutes());
    }

    public function testClipsOvernightReservationToDay(): void
    {
        $overnight = new TimeRange(new DateTimeImmutable('2026-10-19 22:00'), new DateTimeImmutable('2026-10-20 06:00'));

        $clipped = $overnight->clipTo(TimeRange::day(new DateTimeImmutable('2026-10-20 13:45')));

        self::assertSame('2026-10-20 00:00', $clipped?->start->format('Y-m-d H:i'));
        self::assertSame('2026-10-20 06:00', $clipped->end->format('Y-m-d H:i'));
        self::assertNull($overnight->clipTo(TimeRange::day(new DateTimeImmutable('2026-10-22'))));
    }

    private function range(string $from, string $to): TimeRange
    {
        return new TimeRange(new DateTimeImmutable('2026-10-20 ' . $from), new DateTimeImmutable('2026-10-20 ' . $to));
    }
}
