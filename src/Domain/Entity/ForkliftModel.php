<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\FuelType;

final class ForkliftModel
{
    public function __construct(
        public readonly int $id,
        public readonly string $manufacturer,
        public readonly string $modelName,
        public readonly FuelType $fuelType,
        public readonly int $maxLoadKg,
    ) {
    }

    public function displayName(): string
    {
        return sprintf('%s %s', $this->manufacturer, $this->modelName);
    }
}
