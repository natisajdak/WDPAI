<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\TechnicalInspection;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\ValueObject\NewTechnicalInspection;

interface TechnicalInspectionRepositoryInterface
{
    /**
     * @return list<TechnicalInspection> od najnowszego
     */
    public function findByForklift(int $forkliftId): array;

    /**
     * @throws DuplicateValueException numer protokołu już istnieje
     */
    public function create(NewTechnicalInspection $inspection): int;
}
