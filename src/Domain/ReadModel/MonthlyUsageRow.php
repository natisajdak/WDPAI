<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

/**
 * Wiersz raportu miesięcznego (widok v_monthly_usage dołączony do listy wózków).
 */
final class MonthlyUsageRow
{
    public function __construct(
        public readonly int $forkliftId,
        public readonly string $internalCode,
        public readonly string $model,
        public readonly int $reservationsCount,
        public readonly float $hoursUsed,
        public readonly int $faultsCount,
    ) {
    }
}
