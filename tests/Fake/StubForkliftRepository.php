<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Enum\ForkliftStatus;
use App\Domain\Enum\FuelType;
use App\Domain\Query\ForkliftFilter;
use App\Domain\Query\Page;
use App\Domain\ReadModel\FleetStats;
use App\Domain\ReadModel\ForkliftOverview;
use App\Repository\Contract\ForkliftRepositoryInterface;
use DateTimeImmutable;

/**
 * Zwraca wózki zdefiniowane w teście; metody list nie są potrzebne w testach serwisów.
 */
final class StubForkliftRepository implements ForkliftRepositoryInterface
{
    /** @var array<int, ForkliftOverview> */
    private array $forklifts = [];

    public function add(int $id, ForkliftStatus $status = ForkliftStatus::Available, ?string $udtValidUntil = '2027-06-01'): void
    {
        $this->forklifts[$id] = new ForkliftOverview(
            $id, sprintf('WD-%02d', $id), 'SN-' . $id, 2021, $status, 1, 'Magazyn A', 'Linde', 'E20', FuelType::Electric, 2000, 5000,
            $udtValidUntil === null ? null : new DateTimeImmutable($udtValidUntil),
            $udtValidUntil !== null && $udtValidUntil >= '2026-10-20', 0, 0, false,
        );
    }

    public function findOverview(int $id): ?ForkliftOverview
    {
        return $this->forklifts[$id] ?? null;
    }

    public function search(ForkliftFilter $filter): Page
    {
        return new Page(array_values($this->forklifts), count($this->forklifts), 1, ForkliftFilter::PER_PAGE);
    }

    public function findBookableNow(int $limit): array
    {
        return [];
    }

    public function findUdtExpiringWithin(int $days): array
    {
        return [];
    }

    public function findOutOfService(): array
    {
        return [];
    }

    /** @var array<int, ForkliftStatus> */
    public array $statusChanges = [];

    public function updateStatus(int $forkliftId, ForkliftStatus $status): void
    {
        $this->statusChanges[$forkliftId] = $status;
    }

    public function fleetStats(): FleetStats
    {
        return new FleetStats(0, 0, 0, 0, 0);
    }
}
