<?php

declare(strict_types=1);

namespace App\Domain\Policy;

use App\Domain\Enum\ReservationStatus;
use App\Domain\ValueObject\TimeRange;
use DateTimeImmutable;

/**
 * Kiedy można wykonać kontrolę przed jazdą (R6): dla aktywnej rezerwacji, od 30 minut przed jej startem do końca.
 */
final class InspectionPolicy
{
    public const MINUTES_BEFORE_START = 30;

    /**
     * Klucz tłumaczenia powodu, dla którego kontroli nie można teraz wykonać, albo null, gdy można.
     */
    public static function blockReason(ReservationStatus $status, TimeRange $period, DateTimeImmutable $now): ?string
    {
        return match (true) {
            $status !== ReservationStatus::Active => 'inspection.blocked.not_active',
            $now < self::opensAt($period) => 'inspection.blocked.too_early',
            $now >= $period->end => 'inspection.blocked.ended',
            default => null,
        };
    }

    public static function opensAt(TimeRange $period): DateTimeImmutable
    {
        return $period->start->modify(sprintf('-%d minutes', self::MINUTES_BEFORE_START));
    }
}
