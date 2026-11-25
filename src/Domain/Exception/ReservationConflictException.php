<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Rezerwacji nie da się utworzyć ani zmienić z powodu stanu systemu: termin zajęty, wózek niedostępny,
 * operator ma już rezerwację w tym czasie albo rezerwacja nie może zostać anulowana (409).
 */
final class ReservationConflictException extends RuntimeException
{
    public function __construct(public readonly string $messageKey)
    {
        parent::__construct($messageKey);
    }
}
