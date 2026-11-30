<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Reservation;
use App\Domain\Exception\StateConflictException;
use App\Domain\Query\ReservationScope;
use App\Domain\ReadModel\ReservationView;
use App\Domain\ValueObject\TimeRange;
use DateTimeImmutable;

interface ReservationRepositoryInterface
{
    /**
     * Blokuje wiersz wózka do końca transakcji (SELECT ... FOR UPDATE), żeby dwie równoczesne
     * rezerwacje tego samego wózka nie przeszły obie sprawdzenia dostępności.
     *
     * @return bool false, gdy wózek nie istnieje
     */
    public function lockForklift(int $forkliftId): bool;

    /**
     * Status, ważność UDT i kolizje w jednym miejscu: funkcja fn_forklift_is_available() w bazie.
     */
    public function isForkliftAvailable(int $forkliftId, TimeRange $period): bool;

    public function userHasOverlap(int $userId, TimeRange $period): bool;

    /**
     * @throws StateConflictException gdy mimo sprawdzeń zadziała ograniczenie EXCLUDE (wyścig)
     * @return int id nowej rezerwacji
     */
    public function create(int $forkliftId, int $userId, TimeRange $period): int;

    public function findById(int $id): ?Reservation;

    /**
     * Rezerwacje wózka (bez anulowanych) nachodzące na podane okno czasu.
     *
     * @return list<Reservation>
     */
    public function findBusy(int $forkliftId, TimeRange $window): array;

    /**
     * @param int|null $userId null = wszystkich użytkowników (widok kierownika)
     * @return list<ReservationView>
     */
    public function findViews(?int $userId, ReservationScope $scope, DateTimeImmutable $now, ?int $limit = null): array;

    public function cancel(int $id, DateTimeImmutable $at): void;

    /**
     * Anuluje aktywne rezerwacje wózka, które jeszcze się nie zaczęły (wózek wyłączony albo wycofany).
     *
     * @return int liczba anulowanych rezerwacji
     */
    public function cancelFutureForForklift(int $forkliftId, DateTimeImmutable $now): int;

    /**
     * Anuluje przyszłe rezerwacje użytkownika (konto dezaktywowane).
     */
    public function cancelFutureForUser(int $userId, DateTimeImmutable $now): int;
}
