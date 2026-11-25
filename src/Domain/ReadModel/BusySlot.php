<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use App\Domain\ValueObject\TimeRange;

/**
 * Zajęty fragment dnia na osi dostępności wózka. Nie zawiera danych innych operatorów, tylko informację „mój / nie mój”.
 */
final class BusySlot
{
    public function __construct(
        public readonly TimeRange $period,
        public readonly bool $mine,
    ) {
    }
}
