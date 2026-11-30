<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use DateTimeImmutable;

final class NewTechnicalInspection
{
    public function __construct(
        public readonly int $forkliftId,
        public readonly DateTimeImmutable $inspectionDate,
        public readonly DateTimeImmutable $validUntil,
        public readonly string $protocolNumber,
        public readonly ?string $notes,
    ) {
    }
}
