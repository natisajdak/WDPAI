<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Clock;
use App\Database\TransactionRunner;
use App\Domain\Entity\User;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\StateConflictException;
use App\Domain\ValueObject\NewUser;
use App\Repository\Contract\ReservationRepositoryInterface;
use App\Repository\Contract\UserRepositoryInterface;
use App\Security\Ability;
use App\Security\Authorization;

/**
 * Konta użytkowników: lista, zakładanie przez kierownika (bez hasła, z e-mailem powitalnym), dezaktywacja.
 */
final class UserService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ReservationRepositoryInterface $reservations,
        private readonly PasswordResetService $passwords,
        private readonly Authorization $authorization,
        private readonly TransactionRunner $transactions,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @return list<User>
     */
    public function all(User $manager): array
    {
        $this->authorization->authorize($manager, Ability::ManageUsers);

        return $this->users->findAll();
    }

    /**
     * Konto powstaje bez hasła. Nowy pracownik ustawia je sam z linku w e-mailu,
     * więc kierownik nigdy nie zna ani nie przekazuje cudzego hasła.
     *
     * @throws DuplicateValueException adres e-mail jest już zajęty
     */
    public function create(User $manager, NewUser $data): User
    {
        $this->authorization->authorize($manager, Ability::ManageUsers);

        $id = $this->users->create($data);
        $user = $this->users->findById($id) ?? throw new EntityNotFoundException('error.user_not_found');
        $this->passwords->sendWelcome($user);

        return $user;
    }

    /**
     * Dezaktywowany użytkownik traci sesję przy najbliższym żądaniu (AuthService), a jego przyszłe
     * rezerwacje są anulowane, żeby nie blokowały wózków.
     *
     * @return User konto po zmianie
     */
    public function toggleActive(User $manager, int $userId): User
    {
        $this->authorization->authorize($manager, Ability::ManageUsers);

        if ($userId === $manager->id) {
            throw new StateConflictException('admin.users.error.self');
        }

        $user = $this->users->findById($userId) ?? throw new EntityNotFoundException('error.user_not_found');
        $activate = !$user->isActive;

        $this->transactions->transactional(function () use ($user, $activate): void {
            $this->users->setActive($user->id, $activate);

            if (!$activate) {
                $this->reservations->cancelFutureForUser($user->id, $this->clock->now());
            }
        });

        return $this->users->findById($userId) ?? throw new EntityNotFoundException('error.user_not_found');
    }

    public function changeLocale(User $user, string $locale): void
    {
        if ($user->locale !== $locale) {
            $this->users->updateLocale($user->id, $locale);
        }
    }
}
