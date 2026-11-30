<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Database\UniqueViolation;
use App\Domain\Entity\TechnicalInspection;
use App\Domain\ValueObject\NewTechnicalInspection;
use App\Repository\Contract\TechnicalInspectionRepositoryInterface;
use DateTimeImmutable;
use PDOException;

final class PgTechnicalInspectionRepository implements TechnicalInspectionRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findByForklift(int $forkliftId): array
    {
        $rows = $this->database->fetchAll(
            <<<'SQL'
                SELECT id, forklift_id, inspection_date, valid_until, protocol_number, notes
                  FROM technical_inspections
                 WHERE forklift_id = :forklift_id
                 ORDER BY valid_until DESC
                SQL,
            ['forklift_id' => $forkliftId],
        );

        return array_map(
            static fn (array $row): TechnicalInspection => new TechnicalInspection(
                id: (int) $row['id'],
                forkliftId: (int) $row['forklift_id'],
                inspectionDate: new DateTimeImmutable((string) $row['inspection_date']),
                validUntil: new DateTimeImmutable((string) $row['valid_until']),
                protocolNumber: (string) $row['protocol_number'],
                notes: $row['notes'] === null ? null : (string) $row['notes'],
            ),
            $rows,
        );
    }

    public function create(NewTechnicalInspection $inspection): int
    {
        try {
            return (int) $this->database->fetchValue(
                <<<'SQL'
                    INSERT INTO technical_inspections (forklift_id, inspection_date, valid_until, protocol_number, notes)
                    VALUES (:forklift_id, CAST(:inspection_date AS date), CAST(:valid_until AS date), :protocol_number, :notes)
                    RETURNING id
                    SQL,
                [
                    'forklift_id' => $inspection->forkliftId,
                    'inspection_date' => $inspection->inspectionDate->format('Y-m-d'),
                    'valid_until' => $inspection->validUntil->format('Y-m-d'),
                    'protocol_number' => $inspection->protocolNumber,
                    'notes' => $inspection->notes,
                ],
            );
        } catch (PDOException $e) {
            UniqueViolation::rethrow($e, ['technical_inspections_protocol_number_key' => 'protocol_number']);
        }
    }
}
