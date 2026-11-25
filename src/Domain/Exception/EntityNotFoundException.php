<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Rekord, na którym ma działać serwis, nie istnieje. Kontroler zamienia to na 404.
 */
final class EntityNotFoundException extends RuntimeException
{
    public function __construct(public readonly string $messageKey)
    {
        parent::__construct($messageKey);
    }
}
