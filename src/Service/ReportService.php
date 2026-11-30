<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Entity\User;
use App\Domain\ReadModel\MonthlyReport;
use App\Repository\Contract\ReportRepositoryInterface;
use App\Security\Ability;
use App\Security\Authorization;
use DateTimeImmutable;

final class ReportService
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
        private readonly Authorization $authorization,
    ) {
    }

    /**
     * Raport wykorzystania floty z widoku v_monthly_usage dla wskazanego miesiąca.
     */
    public function monthly(User $manager, int $year, int $month): MonthlyReport
    {
        $this->authorization->authorize($manager, Ability::ViewReports);

        $firstDay = (new DateTimeImmutable())->setDate($year, $month, 1)->setTime(0, 0);

        return new MonthlyReport($firstDay, $this->reports->monthlyUsage($firstDay));
    }
}
