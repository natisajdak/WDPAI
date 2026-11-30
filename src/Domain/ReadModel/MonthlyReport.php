<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use DateTimeImmutable;

final class MonthlyReport
{
    /**
     * @param list<MonthlyUsageRow> $rows
     */
    public function __construct(
        public readonly DateTimeImmutable $month,
        public readonly array $rows,
    ) {
    }

    public function totalReservations(): int
    {
        return array_sum(array_map(static fn (MonthlyUsageRow $row): int => $row->reservationsCount, $this->rows));
    }

    public function totalHours(): float
    {
        return array_sum(array_map(static fn (MonthlyUsageRow $row): float => $row->hoursUsed, $this->rows));
    }

    public function totalFaults(): int
    {
        return array_sum(array_map(static fn (MonthlyUsageRow $row): int => $row->faultsCount, $this->rows));
    }

    public function previousMonth(): DateTimeImmutable
    {
        return $this->month->modify('first day of previous month');
    }

    public function nextMonth(): DateTimeImmutable
    {
        return $this->month->modify('first day of next month');
    }
}
