<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Domain\Entity\User;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\Role;
use App\Domain\Exception\ReservationConflictException;
use App\Domain\ValueObject\InspectionAnswer;
use App\Http\Exception\ForbiddenException;
use App\Security\Authorization;
use App\Service\InspectionService;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FrozenClock;
use Tests\Fake\ImmediateTransactionRunner;
use Tests\Fake\InMemoryChecklistRepository;
use Tests\Fake\InMemoryFaultRepository;
use Tests\Fake\InMemoryInspectionRepository;
use Tests\Fake\InMemoryReservationRepository;
use Tests\Fake\StubForkliftRepository;
use Tests\Fake\TestUsers;
use Tests\Fake\TestViewFactory;

final class InspectionServiceTest extends TestCase
{
    private const OWNER_ID = 7;

    private InMemoryReservationRepository $reservations;

    private InMemoryInspectionRepository $inspections;

    private InMemoryFaultRepository $faults;

    private ImmediateTransactionRunner $transactions;

    private FrozenClock $clock;

    private InspectionService $service;

    private int $reservationId;

    protected function setUp(): void
    {
        $this->reservations = new InMemoryReservationRepository();
        $this->reservationId = $this->reservations->add(1, self::OWNER_ID, '2026-10-20 08:00', '2026-10-20 16:00')->id;
        $forklifts = new StubForkliftRepository();
        $forklifts->add(1);
        $this->inspections = new InMemoryInspectionRepository();
        $this->faults = new InMemoryFaultRepository();
        $this->transactions = new ImmediateTransactionRunner();
        $this->clock = new FrozenClock('2026-10-20 07:45');

        $this->service = new InspectionService(
            $this->reservations,
            $forklifts,
            new InMemoryChecklistRepository(),
            $this->inspections,
            $this->faults,
            new Authorization(),
            TestViewFactory::translator(),
            $this->transactions,
            $this->clock,
        );
    }

    public function testAllOkSavesInspectionWithoutFault(): void
    {
        $outcome = $this->service->submit($this->owner(), $this->reservationId, $this->answers(), null);

        self::assertNull($outcome->faultSeverity);
        self::assertFalse($outcome->forkliftDisabled());
        self::assertCount(1, $this->inspections->inspections);
        self::assertSame([], $this->faults->created);
    }

    public function testFailedCriticalItemCreatesCriticalFaultLinkedToInspection(): void
    {
        $outcome = $this->service->submit(
            $this->owner(),
            $this->reservationId,
            $this->answers([1 => 'Pedał zapada się', 2 => 'Cichy klakson']),
            'Zgłoszone kierownikowi',
        );

        self::assertTrue($outcome->forkliftDisabled());
        self::assertCount(1, $this->faults->created);

        $fault = $this->faults->created[0];
        self::assertSame(FaultSeverity::Critical, $fault->severity);
        self::assertSame($outcome->inspectionId, $fault->inspectionId);
        self::assertSame(self::OWNER_ID, $fault->reportedBy);
        self::assertSame("Hamulce robocze i postojowe: Pedał zapada się\nSygnał dźwiękowy: Cichy klakson", $fault->description);
        self::assertSame(1, $this->transactions->transactions, 'Kontrola i usterka zapisują się w jednej transakcji.');
    }

    public function testFailedNonCriticalItemCreatesMediumFault(): void
    {
        $outcome = $this->service->submit($this->owner(), $this->reservationId, $this->answers([3 => 'Łysa opona']), null);

        self::assertSame(FaultSeverity::Medium, $outcome->faultSeverity);
        self::assertFalse($outcome->forkliftDisabled());
    }

    public function testInspectionCanBeDoneOnlyOnce(): void
    {
        $this->service->submit($this->owner(), $this->reservationId, $this->answers(), null);

        $this->expectException(ReservationConflictException::class);
        $this->expectExceptionMessage('inspection.error.already_done');

        $this->service->submit($this->owner(), $this->reservationId, $this->answers(), null);
    }

    public function testTooEarlyIsRejected(): void
    {
        $this->clock->advance('-30 minutes');

        $this->expectException(ReservationConflictException::class);
        $this->expectExceptionMessage('inspection.blocked.too_early');

        $this->service->submit($this->owner(), $this->reservationId, $this->answers(), null);
    }

    public function testOtherOperatorGetsForbidden(): void
    {
        $this->expectException(ForbiddenException::class);

        $this->service->context(TestUsers::make(id: 8), $this->reservationId);
    }

    public function testManagerCanViewButNotSubmit(): void
    {
        $context = $this->service->context(TestUsers::make(id: 1, role: Role::Admin), $this->reservationId);

        self::assertFalse($context->canSubmit());
        self::assertSame('inspection.blocked.not_owner', $context->blockReason);
    }

    private function owner(): User
    {
        return TestUsers::make(id: self::OWNER_ID);
    }

    /**
     * @param array<int, string> $failed id pozycji => opis problemu
     * @return list<InspectionAnswer>
     */
    private function answers(array $failed = []): array
    {
        return array_map(
            static fn (int $id): InspectionAnswer => new InspectionAnswer($id, !isset($failed[$id]), $failed[$id] ?? null),
            [1, 2, 3],
        );
    }
}
