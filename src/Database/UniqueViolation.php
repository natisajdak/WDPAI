<?php

declare(strict_types=1);

namespace App\Database;

use App\Domain\Exception\DuplicateValueException;
use PDOException;

/**
 * Zamienia naruszenie ograniczenia UNIQUE (SQLSTATE 23505) na błąd konkretnego pola formularza.
 * Unikalność sprawdza baza, a nie wcześniejszy SELECT, więc nie ma wyścigu dwóch równoczesnych zapisów.
 */
final class UniqueViolation
{
    private const SQLSTATE = '23505';

    /**
     * @param array<string, string> $constraintToField nazwa ograniczenia w bazie => nazwa pola formularza
     * @throws DuplicateValueException gdy wyjątek dotyczy jednego z podanych ograniczeń
     * @throws PDOException w pozostałych przypadkach (oryginalny wyjątek)
     */
    public static function rethrow(PDOException $e, array $constraintToField): never
    {
        if ($e->getCode() === self::SQLSTATE) {
            foreach ($constraintToField as $constraint => $field) {
                if (str_contains($e->getMessage(), $constraint)) {
                    throw new DuplicateValueException($field);
                }
            }
        }

        throw $e;
    }
}
