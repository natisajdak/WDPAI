<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Domain\Exception\InspectionAlreadyDoneException;
use App\Domain\ReadModel\InspectionResult;
use App\Repository\Contract\InspectionRepositoryInterface;
use DateTimeImmutable;
use PDOException;

final class PgInspectionRepository implements InspectionRepositoryInterface
{
    /** SQLSTATE naruszenia UNIQUE. */
    private const UNIQUE_VIOLATION = '23505';

    public function __construct(private readonly Database $database)
    {
    }

    public function create(int $reservationId, DateTimeImmutable $performedAt, ?string $notes, array $answers): int
    {
        try {
            $inspectionId = (int) $this->database->fetchValue(
                'INSERT INTO inspections (reservation_id, performed_at, notes) VALUES (:reservation_id, :performed_at, :notes) RETURNING id',
                ['reservation_id' => $reservationId, 'performed_at' => $performedAt, 'notes' => $notes],
            );
        } catch (PDOException $e) {
            // Dwa szybkie kliknięcia „Zapisz”: drugie trafia na UNIQUE(reservation_id).
            throw $e->getCode() === self::UNIQUE_VIOLATION ? new InspectionAlreadyDoneException() : $e;
        }

        foreach ($answers as $answer) {
            $this->database->execute(
                <<<'SQL'
                    INSERT INTO inspection_answers (inspection_id, checklist_item_id, is_ok, comment)
                    VALUES (:inspection_id, :item_id, :is_ok, :comment)
                    SQL,
                [
                    'inspection_id' => $inspectionId,
                    'item_id' => $answer->checklistItemId,
                    'is_ok' => $answer->isOk,
                    'comment' => $answer->comment,
                ],
            );
        }

        return $inspectionId;
    }

    public function findByReservation(int $reservationId): ?InspectionResult
    {
        $inspection = $this->database->fetchOne(
            'SELECT id, reservation_id, performed_at, notes FROM inspections WHERE reservation_id = :reservation_id',
            ['reservation_id' => $reservationId],
        );

        if ($inspection === null) {
            return null;
        }

        $answers = $this->database->fetchAll(
            <<<'SQL'
                SELECT c.label_key, c.is_critical, a.is_ok, a.comment
                  FROM inspection_answers a
                  JOIN checklist_items c ON c.id = a.checklist_item_id
                 WHERE a.inspection_id = :inspection_id
                 ORDER BY c.sort_order, c.id
                SQL,
            ['inspection_id' => $inspection['id']],
        );

        return new InspectionResult(
            id: (int) $inspection['id'],
            reservationId: (int) $inspection['reservation_id'],
            performedAt: new DateTimeImmutable((string) $inspection['performed_at']),
            notes: $inspection['notes'] === null ? null : (string) $inspection['notes'],
            answers: array_map(static fn (array $row): array => [
                'labelKey' => (string) $row['label_key'],
                'isCritical' => (bool) $row['is_critical'],
                'isOk' => (bool) $row['is_ok'],
                'comment' => $row['comment'] === null ? null : (string) $row['comment'],
            ], $answers),
        );
    }
}
