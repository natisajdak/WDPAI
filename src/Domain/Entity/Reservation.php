<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\ReservationStatus;
use App\Domain\ValueObject\TimeRange;
use DateTimeImmutable;

final class Reservation
{
    public function __construct(
        public readonly int $id,
        public readonly int $forkliftId,
        public readonly int $userId,
        public readonly TimeRange $period,
        public readonly ReservationStatus $status,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $cancelledAt,
    ) {
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->userId === $user->id;
    }

    public function isCancellableAt(DateTimeImmutable $now): bool
    {
        return self::canCancel($this->status, $this->period, $now);
    }

    /**
     * Anulować można tylko aktywną rezerwację, która jeszcze się nie zaczęła.
     * Wspólna reguła dla encji i widoku listy.
     */
    public static function canCancel(ReservationStatus $status, TimeRange $period, DateTimeImmutable $now): bool
    {
        return $status === ReservationStatus::Active && $period->start > $now;
    }
}
