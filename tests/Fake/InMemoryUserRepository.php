<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Entity\User;
use App\Domain\Enum\Role;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\ValueObject\NewUser;
use App\Repository\Contract\UserRepositoryInterface;
use DateTimeImmutable;

final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    private array $users = [];

    /** @var array<int, DateTimeImmutable> */
    public array $lastLogins = [];

    /** @var array<int, string> */
    public array $passwordHashes = [];

    /** @var array<int, string> */
    public array $locales = [];

    public function __construct(User ...$users)
    {
        foreach ($users as $user) {
            $this->users[$user->id] = $user;
        }
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email === $email) {
                return $user;
            }
        }

        return null;
    }

    public function findAll(): array
    {
        return array_values($this->users);
    }

    public function findActiveByRole(Role $role): array
    {
        return array_values(array_filter($this->users, static fn (User $user): bool => $user->role === $role && $user->isActive));
    }

    public function updateLastLogin(int $userId, DateTimeImmutable $at): void
    {
        $this->lastLogins[$userId] = $at;
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $this->passwordHashes[$userId] = $passwordHash;
    }

    public function updateLocale(int $userId, string $locale): void
    {
        $this->locales[$userId] = $locale;
    }

    public function create(NewUser $user): int
    {
        if ($this->findByEmail($user->email) !== null) {
            throw new DuplicateValueException('email');
        }

        $id = max([0, ...array_keys($this->users)]) + 1;
        $this->users[$id] = new User($id, $user->role, $user->email, null, $user->firstName, $user->lastName, $user->locale, true, new DateTimeImmutable('2026-10-20'), null);

        return $id;
    }

    public function setActive(int $userId, bool $active): void
    {
        $u = $this->users[$userId];
        $this->users[$userId] = new User($u->id, $u->role, $u->email, $u->passwordHash, $u->firstName, $u->lastName, $u->locale, $active, $u->createdAt, $u->lastLoginAt);
    }
}
