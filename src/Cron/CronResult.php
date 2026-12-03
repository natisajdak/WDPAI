<?php

declare(strict_types=1);

namespace App\Cron;

/**
 * Wynik zadania. Opis to klucz tłumaczenia z parametrami, więc historia uruchomień
 * wyświetla się w języku osoby, która ją ogląda.
 */
final class CronResult
{
    /**
     * @param array<string, string|int> $messageParams
     */
    public function __construct(
        public readonly int $affectedRows,
        public readonly string $messageKey,
        public readonly array $messageParams = [],
    ) {
    }
}
