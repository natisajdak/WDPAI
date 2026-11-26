<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Exception\ReservationRuleException;
use App\Domain\Policy\ReservationPolicy;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReservationPolicyTest extends TestCase
{
    private const NOW = '2026-10-20 10:00';

    public function testAcceptsValidPeriod(): void
    {
        $period = (new ReservationPolicy())->period($this->at('2026-10-20 12:00'), $this->at('2026-10-20 20:00'), $this->at(self::NOW));

        self::assertSame(480, $period->durationMinutes());
    }

    public function testStartingJustNowIsAllowed(): void
    {
        $period = (new ReservationPolicy())->period($this->at('2026-10-20 09:57'), $this->at('2026-10-20 12:00'), $this->at(self::NOW));

        self::assertSame('09:57', $period->start->format('H:i'));
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function invalidPeriods(): iterable
    {
        yield 'koniec przed początkiem' => ['2026-10-20 12:00', '2026-10-20 11:00', 'ends_at', 'reservation.error.end_before_start'];
        yield 'w przeszłości' => ['2026-10-20 08:00', '2026-10-20 12:00', 'starts_at', 'reservation.error.start_in_past'];
        yield 'za daleko' => ['2026-11-05 08:00', '2026-11-05 12:00', 'starts_at', 'reservation.error.too_far'];
        yield 'za krótka' => ['2026-10-20 12:00', '2026-10-20 12:20', 'ends_at', 'reservation.error.too_short'];
        yield 'za długa' => ['2026-10-20 12:00', '2026-10-21 01:00', 'ends_at', 'reservation.error.too_long'];
    }

    #[DataProvider('invalidPeriods')]
    public function testRejectsInvalidPeriod(string $start, string $end, string $field, string $messageKey): void
    {
        try {
            (new ReservationPolicy())->period($this->at($start), $this->at($end), $this->at(self::NOW));
            self::fail('Oczekiwano ReservationRuleException.');
        } catch (ReservationRuleException $e) {
            self::assertSame($field, $e->field);
            self::assertSame($messageKey, $e->messageKey);
        }
    }

    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time);
    }
}
