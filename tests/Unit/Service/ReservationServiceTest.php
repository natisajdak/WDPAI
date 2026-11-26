<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Domain\Enum\ForkliftStatus;
use App\Domain\Enum\ReservationStatus;
use App\Domain\Enum\Role;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\ReservationConflictException;
use App\Domain\Exception\ReservationRuleException;
use App\Domain\Policy\ReservationPolicy;
use App\Http\Exception\ForbiddenException;
use App\Security\Authorization;
use App\Service\ReservationService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FrozenClock;
use Tests\Fake\ImmediateTransactionRunner;
use Tests\Fake\InMemoryReservationRepository;
use Tests\Fake\StubForkliftRepository;
use Tests\Fake\TestUsers;

final class ReservationServiceTest extends TestCase
{
    private InMemoryReservationRepository $reservations;

    private StubForkliftRepository $forklifts;

    private ImmediateTransactionRunner $transactions;

    private ReservationService $service;

    protected function setUp(): void
    {
        $this->reservations = new InMemoryReservationRepository();
        $this->forklifts = new StubForkliftRepository();
        $this->forklifts->add(1);
        $this->forklifts->add(2, ForkliftStatus::OutOfService);
        $this->forklifts->add(3, udtValidUntil: '2026-10-21');
        $this->transactions = new ImmediateTransactionRunner();

        $this->service = new ReservationService(
            $this->reservations,
            $this->forklifts,
            new ReservationPolicy(),
            new Authorization(),
            $this->transactions,
            new FrozenClock('2026-10-20 08:00'),
        );
    }

    public function testCreatesReservationInTransactionWithLockedForklift(): void
    {
        $reservation = $this->service->create(TestUsers::make(id: 7), 1, $this->at('2026-10-20 10:00'), $this->at('2026-10-20 18:00'));

        self::assertSame(1, $reservation->forkliftId);
        self::assertSame(7, $reservation->userId);
        self::assertSame(ReservationStatus::Active, $reservation->status);
        self::assertSame(1, $this->transactions->transactions);
        self::assertSame([1], $this->reservations->lockedForklifts);
    }

    public function testRejectsOverlappingReservationOfSameForklift(): void
    {
        $this->reservations->add(1, 8, '2026-10-20 08:00', '2026-10-20 12:00');

        $this->expectConflict('reservation.error.conflict');

        $this->service->create(TestUsers::make(id: 7), 1, $this->at('2026-10-20 11:00'), $this->at('2026-10-20 14:00'));
    }

    public function testAllowsReservationStartingWhenPreviousEnds(): void
    {
        $this->reservations->add(1, 8, '2026-10-20 08:00', '2026-10-20 12:00');

        $reservation = $this->service->create(TestUsers::make(id: 7), 1, $this->at('2026-10-20 12:00'), $this->at('2026-10-20 14:00'));

        self::assertSame('12:00', $reservation->period->start->format('H:i'));
    }

    public function testCancelledReservationDoesNotBlockTheSlot(): void
    {
        $this->reservations->add(1, 8, '2026-10-20 08:00', '2026-10-20 12:00', ReservationStatus::Cancelled);

        $reservation = $this->service->create(TestUsers::make(id: 7), 1, $this->at('2026-10-20 09:00'), $this->at('2026-10-20 11:00'));

        self::assertSame(ReservationStatus::Active, $reservation->status);
    }

    public function testRejectsForkliftOutOfService(): void
    {
        $this->reservations->unavailableForklifts = [2];

        $this->expectConflict('reservation.error.not_bookable');

        $this->service->create(TestUsers::make(), 2, $this->at('2026-10-20 10:00'), $this->at('2026-10-20 12:00'));
    }

    public function testRejectsWhenInspectionExpiresBeforeEnd(): void
    {
        $this->reservations->unavailableForklifts = [3];

        $this->expectConflict('reservation.error.udt_expires');

        $this->service->create(TestUsers::make(), 3, $this->at('2026-10-22 10:00'), $this->at('2026-10-22 12:00'));
    }

    public function testOperatorCannotDriveTwoForkliftsAtOnce(): void
    {
        $this->reservations->add(1, 7, '2026-10-20 09:00', '2026-10-20 13:00');
        $this->forklifts->add(4);
        $this->reservations->existingForklifts[] = 4;

        $this->expectConflict('reservation.error.user_overlap');

        $this->service->create(TestUsers::make(id: 7), 4, $this->at('2026-10-20 12:00'), $this->at('2026-10-20 14:00'));
    }

    public function testUnknownForkliftIsNotFound(): void
    {
        $this->expectException(EntityNotFoundException::class);

        $this->service->create(TestUsers::make(), 999, $this->at('2026-10-20 10:00'), $this->at('2026-10-20 12:00'));
    }

    public function testRuleViolationStopsBeforeTransaction(): void
    {
        try {
            $this->service->create(TestUsers::make(), 1, $this->at('2026-10-20 10:00'), $this->at('2026-10-20 10:10'));
            self::fail('Oczekiwano ReservationRuleException.');
        } catch (ReservationRuleException $e) {
            self::assertSame('ends_at', $e->field);
            self::assertSame(0, $this->transactions->transactions);
        }
    }

    public function testOwnerCancelsFutureReservation(): void
    {
        $reservation = $this->reservations->add(1, 7, '2026-10-21 08:00', '2026-10-21 12:00');

        $this->service->cancel(TestUsers::make(id: 7), $reservation->id);

        self::assertSame(ReservationStatus::Cancelled, $this->reservations->findById($reservation->id)?->status);
    }

    public function testOtherOperatorCannotCancel(): void
    {
        $reservation = $this->reservations->add(1, 7, '2026-10-21 08:00', '2026-10-21 12:00');

        $this->expectException(ForbiddenException::class);

        $this->service->cancel(TestUsers::make(id: 8), $reservation->id);
    }

    public function testManagerCanCancelAnyReservation(): void
    {
        $reservation = $this->reservations->add(1, 7, '2026-10-21 08:00', '2026-10-21 12:00');

        $this->service->cancel(TestUsers::make(id: 1, role: Role::Admin), $reservation->id);

        self::assertSame(ReservationStatus::Cancelled, $this->reservations->findById($reservation->id)?->status);
    }

    public function testStartedReservationCannotBeCancelled(): void
    {
        $reservation = $this->reservations->add(1, 7, '2026-10-20 07:00', '2026-10-20 12:00');

        $this->expectConflict('reservation.error.not_cancellable');

        $this->service->cancel(TestUsers::make(id: 7), $reservation->id);
    }

    public function testBusySlotsAreClippedToDayAndMarkedAsMine(): void
    {
        $this->reservations->add(1, 7, '2026-10-19 22:00', '2026-10-20 06:00');
        $this->reservations->add(1, 8, '2026-10-20 14:00', '2026-10-20 18:00');

        $slots = $this->service->busySlots(TestUsers::make(id: 7), 1, $this->at('2026-10-20'));

        self::assertCount(2, $slots);
        self::assertSame('00:00', $slots[0]->period->start->format('H:i'));
        self::assertTrue($slots[0]->mine);
        self::assertFalse($slots[1]->mine);
    }

    private function expectConflict(string $messageKey): void
    {
        $this->expectException(ReservationConflictException::class);
        $this->expectExceptionMessage($messageKey);
    }

    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time);
    }
}
