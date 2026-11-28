<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Operacji nie da się wykonać z powodu bieżącego stanu systemu (409), np. termin zajęty, wózek niedostępny,
 * rezerwacja już rozpoczęta, kontrola już zapisana albo niedozwolone przejście statusu usterki.
 */
final class StateConflictException extends RuntimeException
{
    public function __construct(public readonly string $messageKey)
    {
        parent::__construct($messageKey);
    }
}
