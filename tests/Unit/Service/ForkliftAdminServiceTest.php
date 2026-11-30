<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Domain\Entity\User;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\ForkliftStatus;
use App\Domain\Enum\ReservationStatus;
use App\Domain\Enum\Role;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\Exception\FieldRuleException;
use App\Domain\Exception\StateConflictException;
use App\Domain\ValueObject\ForkliftData;
use App\Domain\ValueObject\NewTechnicalInspection;
use App\Http\Exception\ForbiddenException;
use App\Security\Authorization;
use App\Service\ForkliftAdminService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FrozenClock;
use Tests\Fake\ImmediateTransactionRunner;
use Tests\Fake\InMemoryFaultRepository;
use Tests\Fake\InMemoryForkliftAdminRepository;
use Tests\Fake\InMemoryReservationRepository;
use Tests\Fake\InMemoryTechnicalInspectionRepository;
use Tests\Fake\TestUsers;

final class ForkliftAdminServiceTest extends TestCase
{
    private InMemoryForkliftAdminRepository $forklifts;

    private InMemoryFaultRepository $faults;

    private InMemoryReservationRepository $reservations;

    private InMemoryTechnicalInspectionRepository $inspections;

    private ForkliftAdminService $service;

    private int $forkliftId;

    protected function setUp(): void
    {
        $this->forklifts = new InMemoryForkliftAdminRepository();
        $this->faults = new InMemoryFaultRepository();
        $this->reservations = new InMemoryReservationRepository();
        $this->inspections = new InMemoryTechnicalInspectionRepository();

        $this->service = new ForkliftAdminService(
            $this->forklifts,
            $this->faults,
            $this->reservations,
            $this->inspections,
            new Authorization(),
            new ImmediateTransactionRunner(),
            new FrozenClock('2026-10-20 08:00'),
        );

        $this->forkliftId = $this->service->create($this->manager(), $this->data('WD-09'));
    }

    public function testDuplicateCodeIsReportedForField(): void
    {
        $this->expectException(DuplicateValueException::class);

        $this->service->create($this->manager(), $this->data('WD-09'));
    }

    public function testTakingOutOfServiceCancelsOnlyFutureReservations(): void
    {
        $future = $this->reservations->add($this->forkliftId, 7, '2026-10-21 08:00', '2026-10-21 12:00');
        $running = $this->reservations->add($this->forkliftId, 8, '2026-10-20 06:00', '2026-10-20 14:00');

        $cancelled = $this->service->update($this->manager(), $this->forkliftId, $this->data('WD-09', ForkliftStatus::Retired));

        self::assertSame(1, $cancelled);
        self::assertSame(ReservationStatus::Cancelled, $this->reservations->findById($future->id)?->status);
        self::assertSame(ReservationStatus::Active, $this->reservations->findById($running->id)?->status);
    }

    public function testCannotRestoreForkliftWithOpenCriticalFault(): void
    {
        $this->service->update($this->manager(), $this->forkliftId, $this->data('WD-09', ForkliftStatus::OutOfService));
        $this->faults->addOpen($this->forkliftId, 7, FaultSeverity::Critical);

        $this->expectException(StateConflictException::class);
        $this->expectExceptionMessage('forklift.error.open_critical_faults');

        $this->service->update($this->manager(), $this->forkliftId, $this->data('WD-09'));
    }

    public function testOperatorCannotManageFleet(): void
    {
        $this->expectException(ForbiddenException::class);

        $this->service->create(TestUsers::make(role: Role::Operator), $this->data('WD-10'));
    }

    public function testAddsInspection(): void
    {
        $this->service->addInspection($this->manager(), $this->inspection('2026-10-15', '2027-10-15'));

        self::assertCount(1, $this->inspections->findByForklift($this->forkliftId));
    }

    public function testInspectionDateCannotBeInFuture(): void
    {
        $this->expectFieldRule('inspection_date', fn () => $this->service->addInspection($this->manager(), $this->inspection('2026-10-21', '2027-10-21')));
    }

    public function testValidUntilMustBeAfterInspectionDate(): void
    {
        $this->expectFieldRule('valid_until', fn () => $this->service->addInspection($this->manager(), $this->inspection('2026-10-15', '2026-10-15')));
    }

    private function manager(): User
    {
        return TestUsers::make(id: 1, role: Role::Admin);
    }

    private function data(string $code, ForkliftStatus $status = ForkliftStatus::Available): ForkliftData
    {
        return new ForkliftData(1, null, $code, 'SN-' . $code, 2024, $status);
    }

    private function inspection(string $date, string $validUntil): NewTechnicalInspection
    {
        return new NewTechnicalInspection($this->forkliftId, new DateTimeImmutable($date), new DateTimeImmutable($validUntil), 'UDT/P/0100', null);
    }

    private function expectFieldRule(string $field, callable $operation): void
    {
        try {
            $operation();
            self::fail('Oczekiwano FieldRuleException.');
        } catch (FieldRuleException $e) {
            self::assertSame($field, $e->field);
        }
    }
}
