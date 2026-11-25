<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Enum\ForkliftStatus;
use App\Domain\Enum\FuelType;
use App\Domain\ReadModel\ForkliftOverview;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ForkliftOverviewTest extends TestCase
{
    public function testAvailableForkliftWithValidInspectionIsBookable(): void
    {
        self::assertTrue($this->forklift()->isBookable());
    }

    public function testOutOfServiceOrRetiredForkliftIsNotBookable(): void
    {
        self::assertFalse($this->forklift(status: ForkliftStatus::OutOfService)->isBookable());
        self::assertFalse($this->forklift(status: ForkliftStatus::Retired)->isBookable());
    }

    public function testForkliftWithExpiredInspectionIsNotBookable(): void
    {
        self::assertFalse($this->forklift(isUdtValid: false)->isBookable());
    }

    public function testUdtExpiryWarningWindowIncludesLastDay(): void
    {
        $today = new DateTimeImmutable('2026-10-20');

        self::assertTrue($this->forklift(udtValidUntil: '2026-11-19')->udtExpiresWithinDays(30, $today));
        self::assertFalse($this->forklift(udtValidUntil: '2026-11-20')->udtExpiresWithinDays(30, $today));
        self::assertFalse($this->forklift(udtValidUntil: null)->udtExpiresWithinDays(30, $today));
    }

    private function forklift(
        ForkliftStatus $status = ForkliftStatus::Available,
        bool $isUdtValid = true,
        ?string $udtValidUntil = '2027-06-01',
    ): ForkliftOverview {
        return new ForkliftOverview(
            id: 1,
            internalCode: 'WD-01',
            serialNumber: 'LND-E20-58213',
            productionYear: 2021,
            status: $status,
            warehouseId: 1,
            warehouseName: 'Magazyn A',
            manufacturer: 'Linde',
            modelName: 'E20',
            fuelType: FuelType::Electric,
            maxLoadKg: 2000,
            maxLiftHeightMm: 5000,
            udtValidUntil: $udtValidUntil === null ? null : new DateTimeImmutable($udtValidUntil),
            isUdtValid: $isUdtValid,
            openFaultsCount: 0,
            openCriticalFaultsCount: 0,
            isInUseNow: false,
        );
    }
}
