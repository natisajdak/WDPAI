<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Wartość pola musi być unikalna, a taka już istnieje (np. e-mail, kod wózka, numer protokołu UDT).
 */
final class DuplicateValueException extends RuntimeException
{
    public function __construct(public readonly string $field)
    {
        parent::__construct(sprintf('Wartość pola %s już istnieje.', $field));
    }
}
