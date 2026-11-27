<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Exception\InspectionAlreadyDoneException;
use App\Domain\ReadModel\InspectionResult;
use App\Domain\ValueObject\InspectionAnswer;
use App\Repository\Contract\InspectionRepositoryInterface;
use DateTimeImmutable;

final class InMemoryInspectionRepository implements InspectionRepositoryInterface
{
    /** @var array<int, array{reservationId: int, answers: list<InspectionAnswer>, notes: ?string}> */
    public array $inspections = [];

    public function create(int $reservationId, DateTimeImmutable $performedAt, ?string $notes, array $answers): int
    {
        if ($this->findByReservation($reservationId) !== null) {
            throw new InspectionAlreadyDoneException();
        }

        $id = count($this->inspections) + 1;
        $this->inspections[$id] = ['reservationId' => $reservationId, 'answers' => $answers, 'notes' => $notes];

        return $id;
    }

    public function findByReservation(int $reservationId): ?InspectionResult
    {
        foreach ($this->inspections as $id => $inspection) {
            if ($inspection['reservationId'] === $reservationId) {
                return new InspectionResult($id, $reservationId, new DateTimeImmutable('2026-10-20 07:50'), $inspection['notes'], []);
            }
        }

        return null;
    }
}
