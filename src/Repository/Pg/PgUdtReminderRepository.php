<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Domain\ReadModel\UdtExpiry;
use App\Repository\Contract\UdtReminderRepositoryInterface;
use DateTimeImmutable;

final class PgUdtReminderRepository implements UdtReminderRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findExpiring(DateTimeImmutable $today, int $withinDays): array
    {
        // Tylko najnowsze badanie każdego wózka: starsze, już zastąpione badania nie powinny generować przypomnień.
        $rows = $this->database->fetchAll(
            <<<'SQL'
                SELECT ti.id, ti.forklift_id, f.internal_code, m.manufacturer || ' ' || m.model_name AS model, ti.valid_until,
                       string_agg(r.days_before::text, ',' ORDER BY r.days_before) AS sent
                  FROM technical_inspections ti
                  JOIN forklifts f ON f.id = ti.forklift_id
                  JOIN forklift_models m ON m.id = f.model_id
                  LEFT JOIN udt_reminders r ON r.technical_inspection_id = ti.id
                 WHERE f.status <> 'RETIRED'
                   AND ti.valid_until BETWEEN CAST(:today AS date) AND CAST(:today AS date) + CAST(:days AS integer)
                   AND ti.valid_until = (SELECT max(t2.valid_until) FROM technical_inspections t2 WHERE t2.forklift_id = ti.forklift_id)
                 GROUP BY ti.id, f.internal_code, m.manufacturer, m.model_name
                 ORDER BY ti.valid_until, f.internal_code
                SQL,
            ['today' => $today->format('Y-m-d'), 'days' => $withinDays],
        );

        return array_map(
            static fn (array $row): UdtExpiry => new UdtExpiry(
                inspectionId: (int) $row['id'],
                forkliftId: (int) $row['forklift_id'],
                forkliftCode: (string) $row['internal_code'],
                forkliftModel: (string) $row['model'],
                validUntil: new DateTimeImmutable((string) $row['valid_until']),
                sentThresholds: $row['sent'] === null ? [] : array_map('intval', explode(',', (string) $row['sent'])),
            ),
            $rows,
        );
    }

    public function claim(int $inspectionId, int $daysBefore): bool
    {
        return $this->database->fetchValue(
            <<<'SQL'
                INSERT INTO udt_reminders (technical_inspection_id, days_before)
                VALUES (:inspection_id, :days_before)
                ON CONFLICT (technical_inspection_id, days_before) DO NOTHING
                RETURNING id
                SQL,
            ['inspection_id' => $inspectionId, 'days_before' => $daysBefore],
        ) !== null;
    }
}
