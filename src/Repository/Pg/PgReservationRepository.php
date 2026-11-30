<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Domain\Entity\Reservation;
use App\Domain\Enum\ReservationStatus;
use App\Domain\Exception\StateConflictException;
use App\Domain\Query\ReservationScope;
use App\Domain\ReadModel\ReservationView;
use App\Domain\ValueObject\TimeRange;
use App\Repository\Contract\ReservationRepositoryInterface;
use DateTimeImmutable;
use PDOException;

final class PgReservationRepository implements ReservationRepositoryInterface
{
    /** SQLSTATE naruszenia ograniczenia EXCLUDE. */
    private const EXCLUSION_VIOLATION = '23P01';

    private const SELECT = 'SELECT r.id, r.forklift_id, r.user_id, r.starts_at, r.ends_at, r.status, r.created_at, r.cancelled_at FROM reservations r';

    public function __construct(private readonly Database $database)
    {
    }

    public function lockForklift(int $forkliftId): bool
    {
        return $this->database->fetchValue('SELECT id FROM forklifts WHERE id = :id FOR UPDATE', ['id' => $forkliftId]) !== null;
    }

    public function isForkliftAvailable(int $forkliftId, TimeRange $period): bool
    {
        return (bool) $this->database->fetchValue(
            'SELECT fn_forklift_is_available(:forklift_id, :from, :to)',
            ['forklift_id' => $forkliftId, 'from' => $period->start, 'to' => $period->end],
        );
    }

    public function userHasOverlap(int $userId, TimeRange $period): bool
    {
        return (bool) $this->database->fetchValue(
            <<<'SQL'
                SELECT EXISTS (
                    SELECT 1
                      FROM reservations
                     WHERE user_id = :user_id
                       AND status <> 'CANCELLED'
                       AND tstzrange(starts_at, ends_at, '[)') && tstzrange(:from, :to, '[)')
                )
                SQL,
            ['user_id' => $userId, 'from' => $period->start, 'to' => $period->end],
        );
    }

    public function create(int $forkliftId, int $userId, TimeRange $period): int
    {
        try {
            return (int) $this->database->fetchValue(
                'INSERT INTO reservations (forklift_id, user_id, starts_at, ends_at) VALUES (:forklift_id, :user_id, :from, :to) RETURNING id',
                ['forklift_id' => $forkliftId, 'user_id' => $userId, 'from' => $period->start, 'to' => $period->end],
            );
        } catch (PDOException $e) {
            if ($e->getCode() !== self::EXCLUSION_VIOLATION) {
                throw $e;
            }

            // Ostatnia linia obrony: równoległe żądanie zdążyło zarezerwować ten termin.
            $key = str_contains($e->getMessage(), 'reservations_user_no_overlap') ? 'reservation.error.user_overlap' : 'reservation.error.conflict';

            throw new StateConflictException($key);
        }
    }

    public function findById(int $id): ?Reservation
    {
        $row = $this->database->fetchOne(self::SELECT . ' WHERE r.id = :id', ['id' => $id]);

        return $row === null ? null : $this->hydrate($row);
    }

    public function findBusy(int $forkliftId, TimeRange $window): array
    {
        $rows = $this->database->fetchAll(
            self::SELECT . <<<'SQL'
                 WHERE r.forklift_id = :forklift_id
                   AND r.status <> 'CANCELLED'
                   AND tstzrange(r.starts_at, r.ends_at, '[)') && tstzrange(:from, :to, '[)')
                 ORDER BY r.starts_at
                SQL,
            ['forklift_id' => $forkliftId, 'from' => $window->start, 'to' => $window->end],
        );

        return array_map($this->hydrate(...), $rows);
    }

    public function findViews(?int $userId, ReservationScope $scope, DateTimeImmutable $now, ?int $limit = null): array
    {
        $conditions = [match ($scope) {
            ReservationScope::Upcoming => "r.status = 'ACTIVE' AND r.ends_at > :now",
            ReservationScope::History => "(r.status = 'COMPLETED' OR (r.status = 'ACTIVE' AND r.ends_at <= :now))",
            ReservationScope::Cancelled => "r.status = 'CANCELLED'",
        }];
        $params = $scope === ReservationScope::Cancelled ? [] : ['now' => $now];

        if ($userId !== null) {
            $conditions[] = 'r.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $sql = <<<'SQL'
            SELECT r.id, r.forklift_id, f.internal_code, m.manufacturer || ' ' || m.model_name AS forklift_model,
                   r.user_id, u.first_name || ' ' || u.last_name AS user_name,
                   r.starts_at, r.ends_at, r.status, (i.id IS NOT NULL) AS has_inspection
              FROM reservations r
              JOIN forklifts f ON f.id = r.forklift_id
              JOIN forklift_models m ON m.id = f.model_id
              JOIN users u ON u.id = r.user_id
              LEFT JOIN inspections i ON i.reservation_id = r.id
            SQL;

        // Nadchodzące od najbliższej, historia i anulowane od najnowszej.
        $order = $scope === ReservationScope::Upcoming ? 'r.starts_at' : 'r.starts_at DESC';
        $sql .= ' WHERE ' . implode(' AND ', $conditions) . ' ORDER BY ' . $order;

        if ($limit !== null) {
            $sql .= ' LIMIT :limit';
            $params['limit'] = $limit;
        }

        return array_map(
            static fn (array $row): ReservationView => new ReservationView(
                id: (int) $row['id'],
                forkliftId: (int) $row['forklift_id'],
                forkliftCode: (string) $row['internal_code'],
                forkliftModel: (string) $row['forklift_model'],
                userId: (int) $row['user_id'],
                userName: (string) $row['user_name'],
                period: new TimeRange(new DateTimeImmutable((string) $row['starts_at']), new DateTimeImmutable((string) $row['ends_at'])),
                status: ReservationStatus::from((string) $row['status']),
                hasInspection: (bool) $row['has_inspection'],
            ),
            $this->database->fetchAll($sql, $params),
        );
    }

    public function cancel(int $id, DateTimeImmutable $at): void
    {
        $this->database->execute(
            "UPDATE reservations SET status = 'CANCELLED', cancelled_at = :at WHERE id = :id AND status = 'ACTIVE'",
            ['at' => $at, 'id' => $id],
        );
    }

    public function cancelFutureForForklift(int $forkliftId, DateTimeImmutable $now): int
    {
        return $this->cancelFuture('forklift_id', $forkliftId, $now);
    }

    public function cancelFutureForUser(int $userId, DateTimeImmutable $now): int
    {
        return $this->cancelFuture('user_id', $userId, $now);
    }

    /**
     * @param 'forklift_id'|'user_id' $column nazwa kolumny ze stałej w kodzie, nigdy z danych użytkownika
     */
    private function cancelFuture(string $column, int $id, DateTimeImmutable $now): int
    {
        return $this->database->execute(
            "UPDATE reservations SET status = 'CANCELLED', cancelled_at = :now WHERE {$column} = :id AND status = 'ACTIVE' AND starts_at > :now",
            ['now' => $now, 'id' => $id],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Reservation
    {
        return new Reservation(
            id: (int) $row['id'],
            forkliftId: (int) $row['forklift_id'],
            userId: (int) $row['user_id'],
            period: new TimeRange(new DateTimeImmutable((string) $row['starts_at']), new DateTimeImmutable((string) $row['ends_at'])),
            status: ReservationStatus::from((string) $row['status']),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            cancelledAt: $row['cancelled_at'] === null ? null : new DateTimeImmutable((string) $row['cancelled_at']),
        );
    }
}
