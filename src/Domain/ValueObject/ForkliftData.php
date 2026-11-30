<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Enum\ForkliftStatus;

/**
 * Dane wózka edytowane przez kierownika (formularz dodawania i edycji).
 */
final class ForkliftData
{
    public function __construct(
        public readonly int $modelId,
        public readonly ?int $warehouseId,
        public readonly string $internalCode,
        public readonly string $serialNumber,
        public readonly int $productionYear,
        public readonly ForkliftStatus $status,
    ) {
    }
}
