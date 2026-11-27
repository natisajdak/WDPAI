<?php

declare(strict_types=1);

namespace App\Domain\Entity;

/**
 * Pozycja checklisty kontroli przed jazdą. Treść jest kluczem tłumaczenia, więc checklista działa w PL i EN.
 */
final class ChecklistItem
{
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $labelKey,
        public readonly bool $isCritical,
    ) {
    }
}
