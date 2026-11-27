<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use App\Domain\Enum\FaultSeverity;

/**
 * Skutek zapisania kontroli: czy powstała usterka i jak poważna (CRITICAL oznacza wyłączenie wózka).
 */
final class InspectionOutcome
{
    public function __construct(
        public readonly int $inspectionId,
        public readonly ?FaultSeverity $faultSeverity,
    ) {
    }

    public function forkliftDisabled(): bool
    {
        return $this->faultSeverity === FaultSeverity::Critical;
    }
}
