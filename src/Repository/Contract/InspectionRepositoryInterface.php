<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Exception\InspectionAlreadyDoneException;
use App\Domain\ReadModel\InspectionResult;
use App\Domain\ValueObject\InspectionAnswer;
use DateTimeImmutable;

interface InspectionRepositoryInterface
{
    /**
     * @param list<InspectionAnswer> $answers
     * @throws InspectionAlreadyDoneException gdy dla rezerwacji istnieje już kontrola (UNIQUE reservation_id)
     * @return int id kontroli
     */
    public function create(int $reservationId, DateTimeImmutable $performedAt, ?string $notes, array $answers): int;

    public function findByReservation(int $reservationId): ?InspectionResult;
}
