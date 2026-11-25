<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Termin łamie regułę rezerwacji (np. za krótka, w przeszłości). Dotyczy konkretnego pola formularza (422).
 */
final class ReservationRuleException extends RuntimeException
{
    /**
     * @param array<string, string|int> $params
     */
    public function __construct(
        public readonly string $field,
        public readonly string $messageKey,
        public readonly array $params = [],
    ) {
        parent::__construct($messageKey);
    }
}
