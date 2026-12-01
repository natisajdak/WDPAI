<?php

declare(strict_types=1);

namespace Tests\Unit\Cron;

use App\Cron\Job\UdtReminderJob;
use App\Domain\Enum\Role;
use App\Mail\MailComposer;
use App\Mail\MailException;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FakeMailer;
use Tests\Fake\FrozenClock;
use Tests\Fake\ImmediateTransactionRunner;
use Tests\Fake\InMemoryUdtReminderRepository;
use Tests\Fake\InMemoryUserRepository;
use Tests\Fake\RollbackOnErrorTransactionRunner;
use Tests\Fake\TestUsers;
use Tests\Fake\TestViewFactory;

final class UdtReminderJobTest extends TestCase
{
    private InMemoryUdtReminderRepository $reminders;

    private FakeMailer $mailer;

    private FrozenClock $clock;

    private UdtReminderJob $job;

    protected function setUp(): void
    {
        $this->reminders = new InMemoryUdtReminderRepository();
        $this->mailer = new FakeMailer();
        $this->clock = new FrozenClock('2026-10-20 06:00');
        $translator = TestViewFactory::translator();

        $users = new InMemoryUserRepository(
            TestUsers::make(id: 1, role: Role::Admin, email: 'admin@cargo.local'),
            TestUsers::make(id: 2, role: Role::Admin, email: 'kierownik2@cargo.local', locale: 'en'),
            TestUsers::make(id: 3, role: Role::Admin, email: 'byly@cargo.local', isActive: false),
            TestUsers::make(id: 4, email: 'operator@cargo.local'),
        );

        $this->job = new UdtReminderJob(
            $this->reminders,
            $users,
            $this->mailer,
            new MailComposer(TestViewFactory::view($translator), $translator),
            new ImmediateTransactionRunner(),
            $this->clock,
            [30, 7],
            'https://cargo.example',
        );
    }

    public function testSendsOneEmailPerActiveManagerListingForklifts(): void
    {
        $this->reminders->addInspection(6, 'WD-05', '2026-10-30');
        $this->reminders->addInspection(9, 'WD-07', '2026-10-24');

        $result = $this->job->run();

        self::assertSame(2, $result->affectedRows);
        self::assertSame(['admin@cargo.local', 'kierownik2@cargo.local'], array_map(static fn ($m) => $m->toEmail, $this->mailer->sent));
        self::assertStringContainsString('WD-05', $this->mailer->sent[0]->textBody);
        self::assertStringContainsString('WD-07', $this->mailer->sent[0]->textBody);
        self::assertSame('Cargo: technical inspections expiring', $this->mailer->sent[1]->subject, 'Każdy w swoim języku.');
        self::assertArrayHasKey('6:30', $this->reminders->claimed);
        self::assertArrayHasKey('9:7', $this->reminders->claimed);
    }

    public function testSecondRunTheSameDaySendsNothing(): void
    {
        $this->reminders->addInspection(6, 'WD-05', '2026-10-30');
        $this->job->run();
        $this->mailer->sent = [];

        $result = $this->job->run();

        self::assertSame(0, $result->affectedRows);
        self::assertSame([], $this->mailer->sent);
    }

    public function testCloserThresholdSendsSecondReminderLater(): void
    {
        $this->reminders->addInspection(6, 'WD-05', '2026-10-30');
        $this->job->run();
        $this->mailer->sent = [];

        $this->clock->advance('+4 days');
        $result = $this->job->run();

        self::assertSame(1, $result->affectedRows, 'Przy 6 dniach do końca idzie przypomnienie z progu 7 dni.');
        self::assertArrayHasKey('6:7', $this->reminders->claimed);
    }

    public function testInspectionAlreadyInsideSevenDaysGetsOnlyOneEmail(): void
    {
        $this->reminders->addInspection(6, 'WD-05', '2026-10-25');

        $this->job->run();

        self::assertSame(['6:7' => true], $this->reminders->claimed, 'Nie wysyłamy naraz przypomnienia 30- i 7-dniowego.');
    }

    public function testNothingToRemind(): void
    {
        $this->reminders->addInspection(6, 'WD-05', '2027-06-01');

        self::assertSame(0, $this->job->run()->affectedRows);
        self::assertSame([], $this->mailer->sent);
    }

    public function testFailedEmailLeavesNothingClaimedSoNextRunRetries(): void
    {
        $this->reminders->addInspection(6, 'WD-05', '2026-10-30');
        $this->mailer->failing = true;

        try {
            (new UdtReminderJob(
                $this->reminders,
                new InMemoryUserRepository(TestUsers::make(id: 1, role: Role::Admin)),
                $this->mailer,
                new MailComposer(TestViewFactory::view(TestViewFactory::translator()), TestViewFactory::translator()),
                new RollbackOnErrorTransactionRunner($this->reminders),
                $this->clock,
                [30, 7],
                'https://cargo.example',
            ))->run();
            self::fail('Oczekiwano błędu wysyłki.');
        } catch (MailException) {
            self::assertSame([], $this->reminders->claimed);
        }
    }
}
