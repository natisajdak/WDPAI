<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Enum\FaultSeverity;

/**
 * Dane nowego zgłoszenia usterki (z formularza albo z negatywnej kontroli przed jazdą).
 */
final class NewFault
{
    public function __construct(
        public readonly int $forkliftId,
        public readonly int $reportedBy,
        public readonly string $title,
        public readonly string $description,
        public readonly FaultSeverity $severity,
        public readonly ?int $inspectionId = null,
    ) {
    }
}
