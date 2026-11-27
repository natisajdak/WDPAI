<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Clock;
use App\Database\TransactionRunner;
use App\Domain\Entity\ChecklistItem;
use App\Domain\Entity\User;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\InspectionAlreadyDoneException;
use App\Domain\Exception\ReservationConflictException;
use App\Domain\Policy\InspectionPolicy;
use App\Domain\ReadModel\InspectionContext;
use App\Domain\ReadModel\InspectionOutcome;
use App\Domain\ValueObject\InspectionAnswer;
use App\Domain\ValueObject\NewFault;
use App\Http\Exception\ForbiddenException;
use App\I18n\Translator;
use App\Repository\Contract\ChecklistRepositoryInterface;
use App\Repository\Contract\FaultRepositoryInterface;
use App\Repository\Contract\ForkliftRepositoryInterface;
use App\Repository\Contract\InspectionRepositoryInterface;
use App\Repository\Contract\ReservationRepositoryInterface;
use App\Security\Ability;
use App\Security\Authorization;
use InvalidArgumentException;

/**
 * Kontrola przed jazdą (R6, R7). Każda odpowiedź „NIE OK” tworzy zgłoszenie usterki;
 * jeśli dotyczy pozycji krytycznej, usterka ma priorytet CRITICAL, a wyzwalacz w bazie wyłącza wózek.
 */
final class InspectionService
{
    public function __construct(
        private readonly ReservationRepositoryInterface $reservations,
        private readonly ForkliftRepositoryInterface $forklifts,
        private readonly ChecklistRepositoryInterface $checklist,
        private readonly InspectionRepositoryInterface $inspections,
        private readonly FaultRepositoryInterface $faults,
        private readonly Authorization $authorization,
        private readonly Translator $translator,
        private readonly TransactionRunner $transactions,
        private readonly Clock $clock,
    ) {
    }

    /**
     * Wynik zobaczy właściciel rezerwacji i kierownik; formularz wyśle tylko właściciel w oknie czasowym.
     */
    public function context(User $user, int $reservationId): InspectionContext
    {
        $reservation = $this->reservations->findById($reservationId) ?? throw new EntityNotFoundException('error.reservation_not_found');
        $isOwner = $reservation->isOwnedBy($user);

        if (!$isOwner && !$this->authorization->can($user, Ability::ViewAllReservations)) {
            throw new ForbiddenException();
        }

        $blockReason = $isOwner
            ? InspectionPolicy::blockReason($reservation->status, $reservation->period, $this->clock->now())
            : 'inspection.blocked.not_owner';

        return new InspectionContext(
            reservation: $reservation,
            forklift: $this->forklifts->findOverview($reservation->forkliftId) ?? throw new EntityNotFoundException('error.forklift_not_found'),
            result: $this->inspections->findByReservation($reservation->id),
            blockReason: $blockReason,
            checklist: $this->checklist->findActive(),
        );
    }

    /**
     * @param list<InspectionAnswer> $answers po jednej dla każdej aktywnej pozycji checklisty
     * @throws ReservationConflictException kontrola już wykonana albo poza oknem czasowym
     */
    public function submit(User $user, int $reservationId, array $answers, ?string $notes): InspectionOutcome
    {
        $context = $this->context($user, $reservationId);

        if ($context->result !== null) {
            throw new ReservationConflictException('inspection.error.already_done');
        }

        if ($context->blockReason !== null) {
            throw new ReservationConflictException($context->blockReason);
        }

        $failed = $this->failedItems($context->checklist, $answers);
        $severity = $this->faultSeverity($failed);

        // Kontrola, odpowiedzi i ewentualna usterka zapisują się razem albo wcale.
        $inspectionId = $this->transactions->transactional(function () use ($context, $user, $answers, $notes, $failed, $severity): int {
            try {
                $inspectionId = $this->inspections->create($context->reservation->id, $this->clock->now(), $notes, $answers);
            } catch (InspectionAlreadyDoneException) {
                throw new ReservationConflictException('inspection.error.already_done');
            }

            if ($severity !== null) {
                $this->faults->create(new NewFault(
                    forkliftId: $context->forklift->id,
                    reportedBy: $user->id,
                    title: $this->translator->trans('inspection.fault_title', ['forklift' => $context->forklift->internalCode]),
                    description: $this->faultDescription($failed),
                    severity: $severity,
                    inspectionId: $inspectionId,
                ));
            }

            return $inspectionId;
        });

        return new InspectionOutcome($inspectionId, $severity);
    }

    /**
     * @param list<ChecklistItem> $checklist
     * @param list<InspectionAnswer> $answers
     * @return list<array{item: ChecklistItem, comment: string}>
     */
    private function failedItems(array $checklist, array $answers): array
    {
        $byItem = [];

        foreach ($answers as $answer) {
            $byItem[$answer->checklistItemId] = $answer;
        }

        $failed = [];

        foreach ($checklist as $item) {
            $answer = $byItem[$item->id] ?? throw new InvalidArgumentException(sprintf('Brak odpowiedzi dla pozycji %s.', $item->code));

            if (!$answer->isOk) {
                $failed[] = ['item' => $item, 'comment' => (string) $answer->comment];
            }
        }

        return $failed;
    }

    /**
     * @param list<array{item: ChecklistItem, comment: string}> $failed
     */
    private function faultSeverity(array $failed): ?FaultSeverity
    {
        if ($failed === []) {
            return null;
        }

        $anyCritical = array_any($failed, static fn (array $f): bool => $f['item']->isCritical);

        return $anyCritical ? FaultSeverity::Critical : FaultSeverity::Medium;
    }

    /**
     * @param list<array{item: ChecklistItem, comment: string}> $failed
     */
    private function faultDescription(array $failed): string
    {
        return implode("\n", array_map(
            fn (array $f): string => sprintf('%s: %s', $this->translator->trans($f['item']->labelKey), $f['comment']),
            $failed,
        ));
    }
}
