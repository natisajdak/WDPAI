<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Domain\Entity\FaultPhoto;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;
use App\Domain\Query\FaultFilter;
use App\Domain\ReadModel\FaultView;
use App\Domain\ValueObject\NewFault;
use App\Repository\Contract\FaultRepositoryInterface;
use DateTimeImmutable;

final class PgFaultRepository implements FaultRepositoryInterface
{
    // Zgłaszający i zamykający mogą być NULL (ON DELETE SET NULL), dlatego LEFT JOIN.
    private const SELECT_VIEW = <<<'SQL'
        SELECT fa.id, fa.forklift_id, f.internal_code, fa.reported_by, reporter.first_name || ' ' || reporter.last_name AS reporter_name,
               i.reservation_id AS inspection_reservation_id, fa.title, fa.description, fa.severity, fa.status,
               fa.created_at, fa.resolved_at, resolver.first_name || ' ' || resolver.last_name AS resolver_name, fa.resolution_note
          FROM faults fa
          JOIN forklifts f ON f.id = fa.forklift_id
          LEFT JOIN users reporter ON reporter.id = fa.reported_by
          LEFT JOIN users resolver ON resolver.id = fa.resolved_by
          LEFT JOIN inspections i ON i.id = fa.inspection_id
        SQL;

    private const SELECT_PHOTO = 'SELECT id, fault_id, file_path, original_name, mime_type, size_bytes FROM fault_photos';

    public function __construct(private readonly Database $database)
    {
    }

    public function create(NewFault $fault): int
    {
        return (int) $this->database->fetchValue(
            <<<'SQL'
                INSERT INTO faults (forklift_id, reported_by, inspection_id, title, description, severity)
                VALUES (:forklift_id, :reported_by, :inspection_id, :title, :description, :severity)
                RETURNING id
                SQL,
            [
                'forklift_id' => $fault->forkliftId,
                'reported_by' => $fault->reportedBy,
                'inspection_id' => $fault->inspectionId,
                'title' => $fault->title,
                'description' => $fault->description,
                'severity' => $fault->severity,
            ],
        );
    }

    public function addPhoto(int $faultId, string $filePath, string $originalName, string $mimeType, int $sizeBytes): void
    {
        $this->database->execute(
            <<<'SQL'
                INSERT INTO fault_photos (fault_id, file_path, original_name, mime_type, size_bytes)
                VALUES (:fault_id, :file_path, :original_name, :mime_type, :size_bytes)
                SQL,
            ['fault_id' => $faultId, 'file_path' => $filePath, 'original_name' => $originalName, 'mime_type' => $mimeType, 'size_bytes' => $sizeBytes],
        );
    }

    public function findView(int $id): ?FaultView
    {
        $row = $this->database->fetchOne(self::SELECT_VIEW . ' WHERE fa.id = :id', ['id' => $id]);

        return $row === null ? null : $this->hydrateView($row);
    }

    public function findViews(?int $reportedBy, FaultFilter $filter): array
    {
        $conditions = [];
        $params = [];

        if ($reportedBy !== null) {
            $conditions[] = 'fa.reported_by = :reported_by';
            $params['reported_by'] = $reportedBy;
        }

        if ($filter->status !== null) {
            $conditions[] = 'fa.status = :status';
            $params['status'] = $filter->status;
        }

        if ($filter->severity !== null) {
            $conditions[] = 'fa.severity = :severity';
            $params['severity'] = $filter->severity;
        }

        if ($filter->forkliftId !== null) {
            $conditions[] = 'fa.forklift_id = :forklift_id';
            $params['forklift_id'] = $filter->forkliftId;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        // Najpierw otwarte i krytyczne, potem najnowsze.
        $order = <<<'SQL'
             ORDER BY (fa.status IN ('OPEN', 'IN_PROGRESS')) DESC,
                      (fa.severity = 'CRITICAL') DESC,
                      fa.created_at DESC
            SQL;

        return array_map($this->hydrateView(...), $this->database->fetchAll(self::SELECT_VIEW . $where . $order, $params));
    }

    public function findPhotos(int $faultId): array
    {
        return array_map(
            $this->hydratePhoto(...),
            $this->database->fetchAll(self::SELECT_PHOTO . ' WHERE fault_id = :fault_id ORDER BY id', ['fault_id' => $faultId]),
        );
    }

    public function findPhoto(int $photoId): ?FaultPhoto
    {
        $row = $this->database->fetchOne(self::SELECT_PHOTO . ' WHERE id = :id', ['id' => $photoId]);

        return $row === null ? null : $this->hydratePhoto($row);
    }

    public function changeStatus(int $faultId, FaultStatus $status, ?int $resolvedBy, ?string $resolutionNote, ?DateTimeImmutable $resolvedAt): void
    {
        $this->database->execute(
            <<<'SQL'
                UPDATE faults
                   SET status = :status, resolved_by = :resolved_by, resolution_note = :note, resolved_at = :resolved_at
                 WHERE id = :id
                SQL,
            ['status' => $status, 'resolved_by' => $resolvedBy, 'note' => $resolutionNote, 'resolved_at' => $resolvedAt, 'id' => $faultId],
        );
    }

    public function countOpenCritical(int $forkliftId): int
    {
        return (int) $this->database->fetchValue(
            "SELECT count(*) FROM faults WHERE forklift_id = :forklift_id AND severity = 'CRITICAL' AND status IN ('OPEN', 'IN_PROGRESS')",
            ['forklift_id' => $forkliftId],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateView(array $row): FaultView
    {
        return new FaultView(
            id: (int) $row['id'],
            forkliftId: (int) $row['forklift_id'],
            forkliftCode: (string) $row['internal_code'],
            reportedById: $row['reported_by'] === null ? null : (int) $row['reported_by'],
            reporterName: $row['reporter_name'] === null ? null : (string) $row['reporter_name'],
            inspectionReservationId: $row['inspection_reservation_id'] === null ? null : (int) $row['inspection_reservation_id'],
            title: (string) $row['title'],
            description: (string) $row['description'],
            severity: FaultSeverity::from((string) $row['severity']),
            status: FaultStatus::from((string) $row['status']),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            resolvedAt: $row['resolved_at'] === null ? null : new DateTimeImmutable((string) $row['resolved_at']),
            resolverName: $row['resolver_name'] === null ? null : (string) $row['resolver_name'],
            resolutionNote: $row['resolution_note'] === null ? null : (string) $row['resolution_note'],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydratePhoto(array $row): FaultPhoto
    {
        return new FaultPhoto(
            (int) $row['id'],
            (int) $row['fault_id'],
            (string) $row['file_path'],
            (string) $row['original_name'],
            (string) $row['mime_type'],
            (int) $row['size_bytes'],
        );
    }
}
