<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\ReadModel\MonthlyUsageRow;
use DateTimeImmutable;

interface ReportRepositoryInterface
{
    /**
     * Wykorzystanie wszystkich wózków w miesiącu, także tych bez rezerwacji (wtedy zera).
     *
     * @param DateTimeImmutable $month pierwszy dzień miesiąca
     * @return list<MonthlyUsageRow>
     */
    public function monthlyUsage(DateTimeImmutable $month): array;
}
