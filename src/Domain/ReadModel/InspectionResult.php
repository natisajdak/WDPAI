<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use DateTimeImmutable;

/**
 * Zapisana kontrola z odpowiedziami i etykietami pozycji checklisty (JOIN inspection_answers + checklist_items).
 */
final class InspectionResult
{
    /**
     * @param list<array{labelKey: string, isCritical: bool, isOk: bool, comment: ?string}> $answers
     */
    public function __construct(
        public readonly int $id,
        public readonly int $reservationId,
        public readonly DateTimeImmutable $performedAt,
        public readonly ?string $notes,
        public readonly array $answers,
    ) {
    }

    /**
     * Wynik nie jest przechowywany w bazie, tylko wyliczany z odpowiedzi (brak redundancji).
     */
    public function passed(): bool
    {
        return array_all($this->answers, static fn (array $answer): bool => $answer['isOk']);
    }
}
