<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Entity\TechnicalInspection;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\ValueObject\NewTechnicalInspection;
use App\Repository\Contract\TechnicalInspectionRepositoryInterface;

final class InMemoryTechnicalInspectionRepository implements TechnicalInspectionRepositoryInterface
{
    /** @var list<TechnicalInspection> */
    public array $inspections = [];

    public function findByForklift(int $forkliftId): array
    {
        return array_values(array_filter($this->inspections, static fn (TechnicalInspection $i): bool => $i->forkliftId === $forkliftId));
    }

    public function create(NewTechnicalInspection $inspection): int
    {
        foreach ($this->inspections as $existing) {
            if ($existing->protocolNumber === $inspection->protocolNumber) {
                throw new DuplicateValueException('protocol_number');
            }
        }

        $id = count($this->inspections) + 1;
        $this->inspections[] = new TechnicalInspection(
            $id,
            $inspection->forkliftId,
            $inspection->inspectionDate,
            $inspection->validUntil,
            $inspection->protocolNumber,
            $inspection->notes,
        );

        return $id;
    }
}
