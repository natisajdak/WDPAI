<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Odpowiedź na jedną pozycję checklisty. „NIE OK” zawsze ma opis problemu (to samo wymusza CHECK w bazie).
 */
final class InspectionAnswer
{
    public function __construct(
        public readonly int $checklistItemId,
        public readonly bool $isOk,
        public readonly ?string $comment = null,
    ) {
        if (!$isOk && ($comment === null || trim($comment) === '')) {
            throw new InvalidArgumentException('Odpowiedź „NIE OK” wymaga opisu problemu.');
        }
    }
}
