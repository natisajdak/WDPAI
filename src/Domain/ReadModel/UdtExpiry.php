<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use DateTimeImmutable;

/**
 * Najnowsze badanie UDT wózka, które wkrótce wygaśnie, razem z progami przypomnień już wysłanymi (np. [30]).
 */
final class UdtExpiry
{
    /**
     * @param list<int> $sentThresholds
     */
    public function __construct(
        public readonly int $inspectionId,
        public readonly int $forkliftId,
        public readonly string $forkliftCode,
        public readonly string $forkliftModel,
        public readonly DateTimeImmutable $validUntil,
        public readonly array $sentThresholds,
    ) {
    }

    public function daysLeft(DateTimeImmutable $today): int
    {
        $interval = $today->setTime(0, 0)->diff($this->validUntil->setTime(0, 0));

        return $interval->invert === 1 ? -$interval->days : (int) $interval->days;
    }
}
