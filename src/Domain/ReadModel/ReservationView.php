<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use App\Domain\Entity\Reservation;
use App\Domain\Enum\ReservationStatus;
use App\Domain\Policy\InspectionPolicy;
use App\Domain\ValueObject\TimeRange;
use DateTimeImmutable;

/**
 * Rezerwacja razem z wózkiem i operatorem do list (JOIN reservations + forklifts + forklift_models + users).
 */
final class ReservationView
{
    public function __construct(
        public readonly int $id,
        public readonly int $forkliftId,
        public readonly string $forkliftCode,
        public readonly string $forkliftModel,
        public readonly int $userId,
        public readonly string $userName,
        public readonly TimeRange $period,
        public readonly ReservationStatus $status,
        public readonly bool $hasInspection,
    ) {
    }

    public function isCancellableAt(DateTimeImmutable $now): bool
    {
        return Reservation::canCancel($this->status, $this->period, $now);
    }

    public function isInProgressAt(DateTimeImmutable $now): bool
    {
        return $this->status === ReservationStatus::Active && $this->period->start <= $now && $now < $this->period->end;
    }

    /**
     * Czy właściciel może teraz wykonać kontrolę przed jazdą (link na liście i pulpicie).
     */
    public function awaitsInspectionAt(DateTimeImmutable $now): bool
    {
        return !$this->hasInspection && InspectionPolicy::blockReason($this->status, $this->period, $now) === null;
    }
}
