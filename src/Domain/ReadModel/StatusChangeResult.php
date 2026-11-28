<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

/**
 * Wynik zmiany statusu usterki: zaktualizowane zgłoszenie i informacja, czy wózek wrócił do eksploatacji.
 */
final class StatusChangeResult
{
    public function __construct(
        public readonly FaultView $fault,
        public readonly bool $forkliftRestored,
    ) {
    }
}
