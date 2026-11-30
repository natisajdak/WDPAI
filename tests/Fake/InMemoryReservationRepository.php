<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Entity\Reservation;
use App\Domain\Enum\ReservationStatus;
use App\Domain\Query\ReservationScope;
use App\Domain\ValueObject\TimeRange;
use App\Repository\Contract\ReservationRepositoryInterface;
use DateTimeImmutable;

/**
 * Rezerwacje w pamięci. Dostępność wózka (w bazie: fn_forklift_is_available) symulują pola $unavailableForklifts
 * oraz kolizje z istniejącymi rezerwacjami.
 */
final class InMemoryReservationRepository implements ReservationRepositoryInterface
{
    /** @var array<int, Reservation> */
    public array $reservations = [];

    /** @var list<int> */
    public array $existingForklifts = [1, 2, 3];

    /** @var list<int> wózki wyłączone albo bez ważnego UDT */
    public array $unavailableForklifts = [];

    /** @var list<int> */
    public array $lockedForklifts = [];

    private int $nextId = 1;

    public function add(int $forkliftId, int $userId, string $from, string $to, ReservationStatus $status = ReservationStatus::Active): Reservation
    {
        $reservation = new Reservation(
            $this->nextId++,
            $forkliftId,
            $userId,
            new TimeRange(new DateTimeImmutable($from), new DateTimeImmutable($to)),
            $status,
            new DateTimeImmutable('2026-10-01'),
            $status === ReservationStatus::Cancelled ? new DateTimeImmutable('2026-10-02') : null,
        );

        return $this->reservations[$reservation->id] = $reservation;
    }

    public function lockForklift(int $forkliftId): bool
    {
        $this->lockedForklifts[] = $forkliftId;

        return in_array($forkliftId, $this->existingForklifts, true);
    }

    public function isForkliftAvailable(int $forkliftId, TimeRange $period): bool
    {
        return !in_array($forkliftId, $this->unavailableForklifts, true) && $this->findBusy($forkliftId, $period) === [];
    }

    public function userHasOverlap(int $userId, TimeRange $period): bool
    {
        return array_any($this->active(), static fn (Reservation $r): bool => $r->userId === $userId && $r->period->overlaps($period));
    }

    public function create(int $forkliftId, int $userId, TimeRange $period): int
    {
        return $this->add($forkliftId, $userId, $period->start->format(DATE_ATOM), $period->end->format(DATE_ATOM))->id;
    }

    public function findById(int $id): ?Reservation
    {
        return $this->reservations[$id] ?? null;
    }

    public function findBusy(int $forkliftId, TimeRange $window): array
    {
        return array_values(array_filter(
            $this->active(),
            static fn (Reservation $r): bool => $r->forkliftId === $forkliftId && $r->period->overlaps($window),
        ));
    }

    public function findViews(?int $userId, ReservationScope $scope, DateTimeImmutable $now, ?int $limit = null): array
    {
        return [];
    }

    public function cancel(int $id, DateTimeImmutable $at): void
    {
        $r = $this->reservations[$id];
        $this->reservations[$id] = new Reservation($r->id, $r->forkliftId, $r->userId, $r->period, ReservationStatus::Cancelled, $r->createdAt, $at);
    }

    public function cancelFutureForForklift(int $forkliftId, DateTimeImmutable $now): int
    {
        return $this->cancelWhere(static fn (Reservation $r): bool => $r->forkliftId === $forkliftId, $now);
    }

    public function cancelFutureForUser(int $userId, DateTimeImmutable $now): int
    {
        return $this->cancelWhere(static fn (Reservation $r): bool => $r->userId === $userId, $now);
    }

    /**
     * @param callable(Reservation): bool $matches
     */
    private function cancelWhere(callable $matches, DateTimeImmutable $now): int
    {
        $count = 0;

        foreach ($this->reservations as $reservation) {
            if ($matches($reservation) && $reservation->status === ReservationStatus::Active && $reservation->period->start > $now) {
                $this->cancel($reservation->id, $now);
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return list<Reservation>
     */
    private function active(): array
    {
        return array_values(array_filter($this->reservations, static fn (Reservation $r): bool => $r->status !== ReservationStatus::Cancelled));
    }
}
