<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\ReadModel\MonthlyReport;
use App\Domain\ReadModel\MonthlyUsageRow;
use App\Validation\Rule\Pattern;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class MonthlyReportTest extends TestCase
{
    public function testTotalsAndNeighbourMonths(): void
    {
        $report = new MonthlyReport(new DateTimeImmutable('2026-01-01'), [
            new MonthlyUsageRow(1, 'WD-01', 'Linde E20', 3, 22.5, 0),
            new MonthlyUsageRow(2, 'WD-02', 'Linde E20', 1, 8.0, 2),
        ]);

        self::assertSame(4, $report->totalReservations());
        self::assertSame(30.5, $report->totalHours());
        self::assertSame(2, $report->totalFaults());
        self::assertSame('2025-12', $report->previousMonth()->format('Y-m'));
        self::assertSame('2026-02', $report->nextMonth()->format('Y-m'));
    }

    public function testForkliftCodePattern(): void
    {
        $rule = new Pattern('/^[A-Z0-9-]+$/', 'validation.code_format');

        self::assertNull($rule->check('WD-09'));
        self::assertNotNull($rule->check('WD 09'));
        self::assertNotNull($rule->check("WD-09'; DROP"));
    }
}
