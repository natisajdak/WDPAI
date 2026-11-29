<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Domain\Entity\User;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;
use App\Domain\Enum\ForkliftStatus;
use App\Domain\Enum\Role;
use App\Domain\Exception\FaultRuleException;
use App\Domain\Exception\StateConflictException;
use App\Domain\Query\FaultFilter;
use App\Http\Exception\ForbiddenException;
use App\Mail\MailComposer;
use App\Security\Authorization;
use App\Service\FaultNotifier;
use App\Service\FaultService;
use App\Upload\FileStorage;
use App\Upload\UploadedFile;
use App\Upload\UploadPolicy;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FakeMailer;
use Tests\Fake\FrozenClock;
use Tests\Fake\ImmediateTransactionRunner;
use Tests\Fake\InMemoryFaultRepository;
use Tests\Fake\InMemoryUserRepository;
use Tests\Fake\StubForkliftRepository;
use Tests\Fake\TestUsers;
use Tests\Fake\TestViewFactory;

final class FaultServiceTest extends TestCase
{
    private InMemoryFaultRepository $faults;

    private StubForkliftRepository $forklifts;

    private FakeMailer $mailer;

    private FaultService $service;

    protected function setUp(): void
    {
        $this->faults = new InMemoryFaultRepository();
        $this->forklifts = new StubForkliftRepository();
        $this->forklifts->add(1);
        $this->forklifts->add(4, ForkliftStatus::OutOfService);
        $this->mailer = new FakeMailer();
        $translator = TestViewFactory::translator();

        $users = new InMemoryUserRepository(
            TestUsers::make(id: 1, role: Role::Admin, email: 'admin@cargo.local'),
            TestUsers::make(id: 2, email: 'operator@cargo.local'),
            TestUsers::make(id: 3, email: 'operator2@cargo.local', locale: 'en'),
        );

        $this->service = new FaultService(
            $this->faults,
            $this->forklifts,
            new UploadPolicy(1024 * 1024),
            new FileStorage(sys_get_temp_dir()),
            new FaultNotifier($users, $this->mailer, new MailComposer(TestViewFactory::view($translator), $translator), 'https://cargo.example'),
            new Authorization(),
            new ImmediateTransactionRunner(),
            new FrozenClock(),
        );
    }

    public function testReportNotifiesManagers(): void
    {
        $fault = $this->service->report(TestUsers::make(id: 2), 1, 'Pęknięta osłona', 'Osłona lampy pękła', FaultSeverity::Low, []);

        self::assertSame(FaultStatus::Open, $fault->status);
        self::assertCount(1, $this->mailer->sent, 'Powiadomienie dostaje jedyny aktywny kierownik.');
        self::assertSame('admin@cargo.local', $this->mailer->sent[0]->toEmail);
        self::assertStringContainsString('https://cargo.example/faults/' . $fault->id, $this->mailer->sent[0]->textBody);
    }

    public function testRejectedPhotoStopsReportBeforeSaving(): void
    {
        $fake = dirname(__DIR__, 2) . '/Fixtures/fake.jpg';

        try {
            $this->service->report(TestUsers::make(id: 2), 1, 'Tytuł', 'Opis usterki', FaultSeverity::Low, [
                new UploadedFile('zdjecie.jpg', $fake, (int) filesize($fake), UPLOAD_ERR_OK),
            ]);
            self::fail('Oczekiwano FaultRuleException.');
        } catch (FaultRuleException $e) {
            self::assertSame('photos', $e->field);
            self::assertSame('upload.error.type', $e->messageKey);
            self::assertSame([], $this->faults->created);
        }
    }

    public function testResolvingLastCriticalFaultRestoresForklift(): void
    {
        $faultId = $this->faults->addOpen(4, 3, FaultSeverity::Critical, FaultStatus::InProgress);

        $result = $this->service->changeStatus($this->manager(), $faultId, FaultStatus::Resolved, 'Wymieniono klocki hamulcowe');

        self::assertTrue($result->forkliftRestored);
        self::assertSame(ForkliftStatus::Available, $this->forklifts->statusChanges[4]);
        self::assertSame(FaultStatus::Resolved, $result->fault->status);
        self::assertSame('Wymieniono klocki hamulcowe', $result->fault->resolutionNote);
        self::assertSame('Cargo: report status changed', $this->mailer->sent[0]->subject, 'Zgłaszający dostaje e-mail w swoim języku.');
    }

    public function testForkliftStaysOutOfServiceWhileAnotherCriticalFaultIsOpen(): void
    {
        $first = $this->faults->addOpen(4, 3, FaultSeverity::Critical, FaultStatus::InProgress);
        $this->faults->addOpen(4, 2, FaultSeverity::Critical);

        $result = $this->service->changeStatus($this->manager(), $first, FaultStatus::Resolved, 'Naprawione');

        self::assertFalse($result->forkliftRestored);
        self::assertSame([], $this->forklifts->statusChanges);
    }

    public function testInvalidTransitionIsConflict(): void
    {
        $faultId = $this->faults->addOpen(1, 2, FaultSeverity::Low);

        $this->expectException(StateConflictException::class);
        $this->expectExceptionMessage('fault.error.invalid_transition');

        $this->service->changeStatus($this->manager(), $faultId, FaultStatus::Resolved, 'Pominięty etap naprawy');
    }

    public function testClosingRequiresNote(): void
    {
        $faultId = $this->faults->addOpen(1, 2, FaultSeverity::Low);

        $this->expectException(FaultRuleException::class);

        $this->service->changeStatus($this->manager(), $faultId, FaultStatus::Rejected, '  ');
    }

    public function testOperatorCannotChangeStatus(): void
    {
        $faultId = $this->faults->addOpen(1, 2, FaultSeverity::Low);

        $this->expectException(ForbiddenException::class);

        $this->service->changeStatus(TestUsers::make(id: 2), $faultId, FaultStatus::InProgress, null);
    }

    public function testOperatorSeesOnlyOwnReports(): void
    {
        $this->faults->addOpen(1, 2, FaultSeverity::Low);
        $foreign = $this->faults->addOpen(1, 3, FaultSeverity::Low);

        self::assertCount(1, $this->service->list(TestUsers::make(id: 2), new FaultFilter()));
        self::assertCount(2, $this->service->list($this->manager(), new FaultFilter()));

        $this->expectException(ForbiddenException::class);
        $this->service->get(TestUsers::make(id: 2), $foreign);
    }

    public function testStatusTransitionsFollowLifecycle(): void
    {
        self::assertSame([FaultStatus::InProgress, FaultStatus::Rejected], FaultStatus::Open->allowedTransitions());
        self::assertSame([FaultStatus::Resolved, FaultStatus::Rejected], FaultStatus::InProgress->allowedTransitions());
        self::assertSame([], FaultStatus::Resolved->allowedTransitions());
        self::assertFalse(FaultStatus::Rejected->canTransitionTo(FaultStatus::Open));
    }

    private function manager(): User
    {
        return TestUsers::make(id: 1, role: Role::Admin, email: 'admin@cargo.local');
    }
}
