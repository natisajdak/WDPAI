<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Domain\Entity\User;
use App\Domain\Enum\ReservationStatus;
use App\Domain\Enum\Role;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\Exception\StateConflictException;
use App\Domain\ValueObject\NewUser;
use App\Http\Exception\ForbiddenException;
use App\Mail\MailComposer;
use App\Security\Authorization;
use App\Security\PasswordHasher;
use App\Service\PasswordResetService;
use App\Service\UserService;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FakeMailer;
use Tests\Fake\FrozenClock;
use Tests\Fake\ImmediateTransactionRunner;
use Tests\Fake\InMemoryPasswordResetTokenRepository;
use Tests\Fake\InMemoryReservationRepository;
use Tests\Fake\InMemoryUserRepository;
use Tests\Fake\TestUsers;
use Tests\Fake\TestViewFactory;

final class UserServiceTest extends TestCase
{
    private InMemoryUserRepository $users;

    private InMemoryReservationRepository $reservations;

    private FakeMailer $mailer;

    private UserService $service;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository(
            TestUsers::make(id: 1, role: Role::Admin, email: 'admin@cargo.local'),
            TestUsers::make(id: 2, email: 'operator@cargo.local'),
        );
        $this->reservations = new InMemoryReservationRepository();
        $this->mailer = new FakeMailer();
        $clock = new FrozenClock('2026-10-20 08:00');
        $transactions = new ImmediateTransactionRunner();
        $translator = TestViewFactory::translator();

        $passwords = new PasswordResetService(
            $this->users,
            new InMemoryPasswordResetTokenRepository(),
            new PasswordHasher(),
            $this->mailer,
            new MailComposer(TestViewFactory::view($translator), $translator),
            $transactions,
            $clock,
            'https://cargo.example',
        );

        $this->service = new UserService($this->users, $this->reservations, $passwords, new Authorization(), $transactions, $clock);
    }

    public function testCreatedAccountHasNoPasswordAndGetsWelcomeEmailInItsLanguage(): void
    {
        $user = $this->service->create($this->manager(), new NewUser(Role::Operator, 'nowy@cargo.local', 'Anna', 'Nowak', 'en'));

        self::assertNull($user->passwordHash);
        self::assertTrue($user->isActive);
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('Cargo: your account is ready', $this->mailer->sent[0]->subject);
        self::assertStringContainsString('/reset-password?token=', $this->mailer->sent[0]->textBody);
        self::assertStringContainsString('72', $this->mailer->sent[0]->textBody, 'Link powitalny ważny 72 godziny.');
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $this->expectException(DuplicateValueException::class);

        $this->service->create($this->manager(), new NewUser(Role::Operator, 'operator@cargo.local', 'A', 'B', 'pl'));
    }

    public function testDeactivationCancelsFutureReservations(): void
    {
        $future = $this->reservations->add(1, 2, '2026-10-21 08:00', '2026-10-21 12:00');

        $user = $this->service->toggleActive($this->manager(), 2);

        self::assertFalse($user->isActive);
        self::assertSame(ReservationStatus::Cancelled, $this->reservations->findById($future->id)?->status);
        self::assertTrue($this->service->toggleActive($this->manager(), 2)->isActive, 'Ponowne kliknięcie aktywuje konto.');
    }

    public function testManagerCannotDeactivateThemselves(): void
    {
        $this->expectException(StateConflictException::class);

        $this->service->toggleActive($this->manager(), 1);
    }

    public function testOperatorCannotManageAccounts(): void
    {
        $this->expectException(ForbiddenException::class);

        $this->service->toggleActive(TestUsers::make(id: 2), 1);
    }

    private function manager(): User
    {
        return TestUsers::make(id: 1, role: Role::Admin, email: 'admin@cargo.local');
    }
}
