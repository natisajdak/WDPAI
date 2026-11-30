<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Entity\ForkliftModel;
use App\Domain\Enum\FuelType;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\ValueObject\ForkliftData;
use App\Repository\Contract\ForkliftAdminRepositoryInterface;

final class InMemoryForkliftAdminRepository implements ForkliftAdminRepositoryInterface
{
    /** @var array<int, ForkliftData> */
    public array $forklifts = [];

    public function findData(int $id): ?ForkliftData
    {
        return $this->forklifts[$id] ?? null;
    }

    public function create(ForkliftData $data): int
    {
        $this->assertUnique($data, null);
        $id = count($this->forklifts) + 1;
        $this->forklifts[$id] = $data;

        return $id;
    }

    public function update(int $id, ForkliftData $data): void
    {
        $this->assertUnique($data, $id);
        $this->forklifts[$id] = $data;
    }

    public function findModels(): array
    {
        return [new ForkliftModel(1, 'Linde', 'E20', FuelType::Electric, 2000)];
    }

    private function assertUnique(ForkliftData $data, ?int $exceptId): void
    {
        foreach ($this->forklifts as $id => $existing) {
            if ($id !== $exceptId && $existing->internalCode === $data->internalCode) {
                throw new DuplicateValueException('internal_code');
            }
        }
    }
}
