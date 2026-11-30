<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\ForkliftModel;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\ValueObject\ForkliftData;

/**
 * Zapis danych wózków przez kierownika. Odczyty list i szczegółów są w ForkliftRepositoryInterface.
 */
interface ForkliftAdminRepositoryInterface
{
    public function findData(int $id): ?ForkliftData;

    /**
     * @throws DuplicateValueException kod wewnętrzny albo numer seryjny już istnieje
     */
    public function create(ForkliftData $data): int;

    /**
     * @throws DuplicateValueException
     */
    public function update(int $id, ForkliftData $data): void;

    /**
     * @return list<ForkliftModel>
     */
    public function findModels(): array;
}
