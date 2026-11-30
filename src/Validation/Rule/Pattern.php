<?php

declare(strict_types=1);

namespace App\Validation\Rule;

use App\Validation\Violation;

/**
 * Tekst pasujący do wyrażenia regularnego, np. kod wózka „WD-09”.
 */
final class Pattern implements Rule
{
    public function __construct(
        private readonly string $regex,
        private readonly string $messageKey,
    ) {
    }

    public function check(mixed $value): ?Violation
    {
        return is_string($value) && preg_match($this->regex, $value) === 1 ? null : new Violation($this->messageKey);
    }
}
