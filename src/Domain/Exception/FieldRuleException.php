<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Dane łamią regułę biznesową dotyczącą konkretnego pola formularza (422), np. rezerwacja za krótka,
 * odrzucone zdjęcie, brak notatki przy zamknięciu usterki albo data ważności UDT przed datą badania.
 */
final class FieldRuleException extends RuntimeException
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
