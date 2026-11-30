<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Domain\ReadModel\MonthlyUsageRow;
use App\Repository\Contract\ReportRepositoryInterface;
use DateTimeImmutable;

final class PgReportRepository implements ReportRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function monthlyUsage(DateTimeImmutable $month): array
    {
        // Widok v_monthly_usage zawiera tylko wózki z aktywnością w danym miesiącu; LEFT JOIN dokłada pozostałe z zerami.
        // Wycofane wózki pojawiają się tylko wtedy, gdy w tym miesiącu coś się z nimi działo.
        $rows = $this->database->fetchAll(
            <<<'SQL'
                SELECT f.id, f.internal_code, m.manufacturer || ' ' || m.model_name AS model,
                       coalesce(u.reservations_count, 0) AS reservations_count,
                       coalesce(u.hours_used, 0) AS hours_used,
                       coalesce(u.faults_count, 0) AS faults_count
                  FROM forklifts f
                  JOIN forklift_models m ON m.id = f.model_id
                  LEFT JOIN v_monthly_usage u ON u.forklift_id = f.id AND u.month = CAST(:month AS date)
                 WHERE f.status <> 'RETIRED' OR u.forklift_id IS NOT NULL
                 ORDER BY f.internal_code
                SQL,
            ['month' => $month->format('Y-m-d')],
        );

        return array_map(
            static fn (array $row): MonthlyUsageRow => new MonthlyUsageRow(
                (int) $row['id'],
                (string) $row['internal_code'],
                (string) $row['model'],
                (int) $row['reservations_count'],
                (float) $row['hours_used'],
                (int) $row['faults_count'],
            ),
            $rows,
        );
    }
}
