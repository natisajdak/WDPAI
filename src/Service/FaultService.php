<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Clock;
use App\Database\TransactionRunner;
use App\Domain\Entity\FaultPhoto;
use App\Domain\Entity\User;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;
use App\Domain\Enum\ForkliftStatus;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\FaultRuleException;
use App\Domain\Exception\StateConflictException;
use App\Domain\Query\FaultFilter;
use App\Domain\ReadModel\FaultView;
use App\Domain\ReadModel\StatusChangeResult;
use App\Domain\ValueObject\NewFault;
use App\Http\Exception\ForbiddenException;
use App\Repository\Contract\FaultRepositoryInterface;
use App\Repository\Contract\ForkliftRepositoryInterface;
use App\Security\Ability;
use App\Security\Authorization;
use App\Upload\FileStorage;
use App\Upload\UploadedFile;
use App\Upload\UploadPolicy;
use App\Upload\UploadRejectedException;
use Throwable;

/**
 * Zgłaszanie usterek ze zdjęciami i ich obsługa przez kierownika (R8, R10).
 */
final class FaultService
{
    private const PHOTO_DIRECTORY = 'faults';

    public function __construct(
        private readonly FaultRepositoryInterface $faults,
        private readonly ForkliftRepositoryInterface $forklifts,
        private readonly UploadPolicy $uploadPolicy,
        private readonly FileStorage $storage,
        private readonly FaultNotifier $notifier,
        private readonly Authorization $authorization,
        private readonly TransactionRunner $transactions,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @param list<UploadedFile> $photos
     * @throws FaultRuleException odrzucone zdjęcie
     * @throws EntityNotFoundException wózek nie istnieje
     */
    public function report(User $reporter, int $forkliftId, string $title, string $description, FaultSeverity $severity, array $photos): FaultView
    {
        $this->forklifts->findOverview($forkliftId) ?? throw new EntityNotFoundException('error.forklift_not_found');

        try {
            $validated = $this->uploadPolicy->validateAll($photos);
        } catch (UploadRejectedException $e) {
            throw new FaultRuleException('photos', $e->messageKey, $e->params);
        }

        // Pliki zapisujemy przed transakcją; jeśli zapis w bazie się nie uda, usuwamy je, żeby nie zostały sieroty.
        $stored = [];

        try {
            foreach ($validated as $upload) {
                $stored[] = ['upload' => $upload, 'path' => $this->storage->store($upload, self::PHOTO_DIRECTORY)];
            }

            $faultId = $this->transactions->transactional(function () use ($reporter, $forkliftId, $title, $description, $severity, $stored): int {
                $faultId = $this->faults->create(new NewFault($forkliftId, $reporter->id, $title, $description, $severity));

                foreach ($stored as $file) {
                    $this->faults->addPhoto(
                        $faultId,
                        $file['path'],
                        $file['upload']->file->safeDisplayName(),
                        $file['upload']->mimeType,
                        $file['upload']->file->size,
                    );
                }

                return $faultId;
            });
        } catch (Throwable $e) {
            foreach ($stored as $file) {
                $this->storage->delete($file['path']);
            }

            throw $e;
        }

        $fault = $this->faults->findView($faultId) ?? throw new EntityNotFoundException('error.fault_not_found');
        $this->notifier->faultReported($fault);

        return $fault;
    }

    /**
     * Zmiana statusu przez kierownika. Zamknięcie ostatniej otwartej usterki krytycznej przywraca wózek do pracy.
     *
     * @throws StateConflictException niedozwolone przejście statusu (409)
     * @throws FaultRuleException brak notatki przy zamknięciu (422)
     */
    public function changeStatus(User $manager, int $faultId, FaultStatus $target, ?string $note): StatusChangeResult
    {
        $this->authorization->authorize($manager, Ability::HandleFaults);
        $fault = $this->faults->findView($faultId) ?? throw new EntityNotFoundException('error.fault_not_found');

        if (!$fault->status->canTransitionTo($target)) {
            throw new StateConflictException('fault.error.invalid_transition');
        }

        if ($target->isClosed() && ($note === null || trim($note) === '')) {
            throw new FaultRuleException('resolution_note', 'fault.error.note_required');
        }

        $restored = $this->transactions->transactional(function () use ($manager, $fault, $target, $note): bool {
            $closed = $target->isClosed();
            $this->faults->changeStatus(
                $fault->id,
                $target,
                $closed ? $manager->id : null,
                $closed ? $note : null,
                $closed ? $this->clock->now() : null,
            );

            return $closed && $fault->severity === FaultSeverity::Critical && $this->restoreForkliftIfFixed($fault->forkliftId);
        });

        $updated = $this->faults->findView($fault->id) ?? throw new EntityNotFoundException('error.fault_not_found');
        $this->notifier->statusChanged($updated);

        return new StatusChangeResult($updated, $restored);
    }

    /**
     * Operator widzi swoje zgłoszenia, kierownik wszystkie.
     *
     * @return list<FaultView>
     */
    public function list(User $user, FaultFilter $filter): array
    {
        $reportedBy = $this->authorization->can($user, Ability::HandleFaults) ? null : $user->id;

        return $this->faults->findViews($reportedBy, $filter);
    }

    public function get(User $user, int $faultId): FaultView
    {
        $fault = $this->faults->findView($faultId) ?? throw new EntityNotFoundException('error.fault_not_found');
        $this->assertCanView($user, $fault);

        return $fault->withPhotos($this->faults->findPhotos($fault->id));
    }

    /**
     * Zdjęcie wraz ze sprawdzeniem, że użytkownik może oglądać zgłoszenie, do którego należy.
     */
    public function photo(User $user, int $photoId): FaultPhoto
    {
        $photo = $this->faults->findPhoto($photoId) ?? throw new EntityNotFoundException('error.photo_not_found');
        $fault = $this->faults->findView($photo->faultId) ?? throw new EntityNotFoundException('error.fault_not_found');
        $this->assertCanView($user, $fault);

        return $photo;
    }

    private function assertCanView(User $user, FaultView $fault): void
    {
        if (!$fault->isReportedBy($user) && !$this->authorization->can($user, Ability::HandleFaults)) {
            throw new ForbiddenException();
        }
    }

    private function restoreForkliftIfFixed(int $forkliftId): bool
    {
        $forklift = $this->forklifts->findOverview($forkliftId);

        if ($forklift?->status !== ForkliftStatus::OutOfService || $this->faults->countOpenCritical($forkliftId) > 0) {
            return false;
        }

        $this->forklifts->updateStatus($forkliftId, ForkliftStatus::Available);

        return true;
    }
}
