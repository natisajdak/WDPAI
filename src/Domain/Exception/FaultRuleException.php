<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Niepoprawne dane zgłoszenia albo zmiany statusu dotyczące konkretnego pola (422),
 * np. odrzucone zdjęcie albo brak notatki przy zamknięciu usterki.
 */
final class FaultRuleException extends RuntimeException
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
