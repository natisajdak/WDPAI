<?php

declare(strict_types=1);

namespace App\Domain\Policy;

use App\Domain\Exception\ReservationRuleException;
use App\Domain\ValueObject\TimeRange;
use DateTimeImmutable;

/**
 * Reguły terminu rezerwacji niezależne od stanu bazy (R4).
 * Kolizje z innymi rezerwacjami, status wózka i UDT sprawdza ReservationService w transakcji.
 */
final class ReservationPolicy
{
    public const MIN_MINUTES = 30;
    public const MAX_MINUTES = 12 * 60;
    public const MAX_DAYS_AHEAD = 14;

    /** Formularz wypełnia się chwilę, więc start „teraz” nie może zostać odrzucony jako przeszły. */
    public const PAST_TOLERANCE_MINUTES = 5;

    /**
     * @throws ReservationRuleException
     */
    public function period(DateTimeImmutable $start, DateTimeImmutable $end, DateTimeImmutable $now): TimeRange
    {
        if ($end <= $start) {
            throw new ReservationRuleException('ends_at', 'reservation.error.end_before_start');
        }

        if ($start < $now->modify(sprintf('-%d minutes', self::PAST_TOLERANCE_MINUTES))) {
            throw new ReservationRuleException('starts_at', 'reservation.error.start_in_past');
        }

        if ($start > $now->modify(sprintf('+%d days', self::MAX_DAYS_AHEAD))) {
            throw new ReservationRuleException('starts_at', 'reservation.error.too_far', ['days' => self::MAX_DAYS_AHEAD]);
        }

        $period = new TimeRange($start, $end);

        if ($period->durationMinutes() < self::MIN_MINUTES) {
            throw new ReservationRuleException('ends_at', 'reservation.error.too_short', ['minutes' => self::MIN_MINUTES]);
        }

        if ($period->durationMinutes() > self::MAX_MINUTES) {
            throw new ReservationRuleException('ends_at', 'reservation.error.too_long', ['hours' => intdiv(self::MAX_MINUTES, 60)]);
        }

        return $period;
    }
}
