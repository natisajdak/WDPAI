<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use App\Domain\Entity\ChecklistItem;
use App\Domain\Entity\Reservation;

/**
 * Wszystko, czego potrzebuje strona kontroli: rezerwacja, wózek, ewentualny zapisany wynik
 * oraz powód, dla którego formularza nie można teraz wysłać (null = można).
 */
final class InspectionContext
{
    /**
     * @param list<ChecklistItem> $checklist
     */
    public function __construct(
        public readonly Reservation $reservation,
        public readonly ForkliftOverview $forklift,
        public readonly ?InspectionResult $result,
        public readonly ?string $blockReason,
        public readonly array $checklist,
    ) {
    }

    public function canSubmit(): bool
    {
        return $this->result === null && $this->blockReason === null;
    }
}
