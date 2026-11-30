<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Enum\Role;

/**
 * Konto zakładane przez kierownika. Bez hasła: użytkownik ustawia je sam z linku w e-mailu powitalnym.
 */
final class NewUser
{
    public function __construct(
        public readonly Role $role,
        public readonly string $email,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $locale,
    ) {
    }
}
