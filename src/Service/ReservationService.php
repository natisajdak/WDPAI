<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Clock;
use App\Database\TransactionRunner;
use App\Domain\Entity\Reservation;
use App\Domain\Entity\User;
use App\Domain\Enum\ForkliftStatus;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\ReservationConflictException;
use App\Domain\Exception\ReservationRuleException;
use App\Domain\Policy\ReservationPolicy;
use App\Domain\Query\ReservationScope;
use App\Domain\ReadModel\BusySlot;
use App\Domain\ReadModel\ReservationView;
use App\Domain\ValueObject\TimeRange;
use App\Http\Exception\ForbiddenException;
use App\Repository\Contract\ForkliftRepositoryInterface;
use App\Repository\Contract\ReservationRepositoryInterface;
use App\Security\Ability;
use App\Security\Authorization;
use DateTimeImmutable;

/**
 * Rezerwowanie wózków (R1–R5), anulowanie (R9) i oś dostępności wózka.
 */
final class ReservationService
{
    public function __construct(
        private readonly ReservationRepositoryInterface $reservations,
        private readonly ForkliftRepositoryInterface $forklifts,
        private readonly ReservationPolicy $policy,
        private readonly Authorization $authorization,
        private readonly TransactionRunner $transactions,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @throws ReservationRuleException termin łamie reguły (za krótki, w przeszłości…)
     * @throws ReservationConflictException wózek niedostępny, termin zajęty albo operator ma inną rezerwację
     * @throws EntityNotFoundException wózek nie istnieje
     */
    public function create(User $user, int $forkliftId, DateTimeImmutable $start, DateTimeImmutable $end): Reservation
    {
        $period = $this->policy->period($start, $end, $this->clock->now());

        return $this->transactions->transactional(function () use ($user, $forkliftId, $period): Reservation {
            // Blokada wiersza wózka: równoległe rezerwacje tego wózka czekają, aż ta transakcja się zakończy.
            if (!$this->reservations->lockForklift($forkliftId)) {
                throw new EntityNotFoundException('error.forklift_not_found');
            }

            if (!$this->reservations->isForkliftAvailable($forkliftId, $period)) {
                throw new ReservationConflictException($this->unavailabilityReason($forkliftId, $period));
            }

            if ($this->reservations->userHasOverlap($user->id, $period)) {
                throw new ReservationConflictException('reservation.error.user_overlap');
            }

            $id = $this->reservations->create($forkliftId, $user->id, $period);

            return $this->reservations->findById($id) ?? throw new EntityNotFoundException('error.reservation_not_found');
        });
    }

    /**
     * Anulować może właściciel rezerwacji albo kierownik, i tylko przed jej rozpoczęciem.
     */
    public function cancel(User $user, int $reservationId): void
    {
        $reservation = $this->reservations->findById($reservationId) ?? throw new EntityNotFoundException('error.reservation_not_found');

        if (!$reservation->isOwnedBy($user) && !$this->authorization->can($user, Ability::ViewAllReservations)) {
            // Cudza rezerwacja: 403, nawet jeśli ktoś zna jej id (ochrona przed IDOR).
            throw new ForbiddenException();
        }

        if (!$reservation->isCancellableAt($this->clock->now())) {
            throw new ReservationConflictException('reservation.error.not_cancellable');
        }

        $this->reservations->cancel($reservation->id, $this->clock->now());
    }

    /**
     * Zajęte fragmenty jednego dnia na osi dostępności, przycięte do granic doby.
     *
     * @return list<BusySlot>
     */
    public function busySlots(User $user, int $forkliftId, DateTimeImmutable $day): array
    {
        $window = TimeRange::day($day);
        $slots = [];

        foreach ($this->reservations->findBusy($forkliftId, $window) as $reservation) {
            $clipped = $reservation->period->clipTo($window);

            if ($clipped !== null) {
                $slots[] = new BusySlot($clipped, $reservation->isOwnedBy($user));
            }
        }

        return $slots;
    }

    /**
     * Operator widzi swoje rezerwacje, kierownik wszystkie.
     *
     * @return list<ReservationView>
     */
    public function list(User $user, ReservationScope $scope, ?int $limit = null): array
    {
        $userId = $this->authorization->can($user, Ability::ViewAllReservations) ? null : $user->id;

        return $this->reservations->findViews($userId, $scope, $this->clock->now(), $limit);
    }

    /**
     * Dokładniejszy powód niż „niedostępny”, żeby operator wiedział, czy wybrać inny termin, czy inny wózek.
     */
    private function unavailabilityReason(int $forkliftId, TimeRange $period): string
    {
        $forklift = $this->forklifts->findOverview($forkliftId);

        if ($forklift === null || $forklift->status !== ForkliftStatus::Available) {
            return 'reservation.error.not_bookable';
        }

        if ($forklift->udtValidUntil === null || $forklift->udtValidUntil->format('Y-m-d') < $period->end->format('Y-m-d')) {
            return 'reservation.error.udt_expires';
        }

        return 'reservation.error.conflict';
    }
}
