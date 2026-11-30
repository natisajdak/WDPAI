<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\User;
use App\Domain\Enum\Role;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\ValueObject\NewUser;
use DateTimeImmutable;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    /**
     * @param string $email adres już znormalizowany do małych liter
     */
    public function findByEmail(string $email): ?User;

    /**
     * @return list<User> posortowani po nazwisku i imieniu
     */
    public function findAll(): array;

    /**
     * Aktywni użytkownicy z daną rolą, np. kierownicy do powiadomień o usterkach.
     *
     * @return list<User>
     */
    public function findActiveByRole(Role $role): array;

    public function updateLastLogin(int $userId, DateTimeImmutable $at): void;

    public function updatePasswordHash(int $userId, string $passwordHash): void;

    public function updateLocale(int $userId, string $locale): void;

    /**
     * @throws DuplicateValueException adres e-mail jest już zajęty
     */
    public function create(NewUser $user): int;

    public function setActive(int $userId, bool $active): void;
}
