<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Domain\ValueObject\NewFault;
use App\Repository\Contract\FaultRepositoryInterface;

final class PgFaultRepository implements FaultRepositoryInterface
{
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
}
