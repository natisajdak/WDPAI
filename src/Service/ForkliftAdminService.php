<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Clock;
use App\Database\TransactionRunner;
use App\Domain\Entity\ForkliftModel;
use App\Domain\Entity\User;
use App\Domain\Enum\ForkliftStatus;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\FieldRuleException;
use App\Domain\Exception\StateConflictException;
use App\Domain\ValueObject\ForkliftData;
use App\Domain\ValueObject\NewTechnicalInspection;
use App\Repository\Contract\FaultRepositoryInterface;
use App\Repository\Contract\ForkliftAdminRepositoryInterface;
use App\Repository\Contract\ReservationRepositoryInterface;
use App\Repository\Contract\TechnicalInspectionRepositoryInterface;
use App\Security\Ability;
use App\Security\Authorization;

/**
 * Zarządzanie flotą przez kierownika: dodawanie i edycja wózków, zmiana statusu, badania UDT.
 */
final class ForkliftAdminService
{
    public function __construct(
        private readonly ForkliftAdminRepositoryInterface $forklifts,
        private readonly FaultRepositoryInterface $faults,
        private readonly ReservationRepositoryInterface $reservations,
        private readonly TechnicalInspectionRepositoryInterface $inspections,
        private readonly Authorization $authorization,
        private readonly TransactionRunner $transactions,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @return list<ForkliftModel>
     */
    public function models(): array
    {
        return $this->forklifts->findModels();
    }

    public function data(User $manager, int $forkliftId): ForkliftData
    {
        $this->authorization->authorize($manager, Ability::ManageFleet);

        return $this->forklifts->findData($forkliftId) ?? throw new EntityNotFoundException('error.forklift_not_found');
    }

    /**
     * @throws DuplicateValueException
     */
    public function create(User $manager, ForkliftData $data): int
    {
        $this->authorization->authorize($manager, Ability::ManageFleet);

        return $this->forklifts->create($data);
    }

    /**
     * Wyłączenie albo wycofanie wózka anuluje jego przyszłe rezerwacje (w tej samej transakcji).
     * Przywrócenie do pracy jest zablokowane, dopóki wózek ma otwarte usterki krytyczne.
     *
     * @throws StateConflictException
     * @throws DuplicateValueException
     * @return int liczba anulowanych rezerwacji
     */
    public function update(User $manager, int $forkliftId, ForkliftData $data): int
    {
        $current = $this->data($manager, $forkliftId);

        if ($data->status === ForkliftStatus::Available && $current->status !== ForkliftStatus::Available
            && $this->faults->countOpenCritical($forkliftId) > 0) {
            throw new StateConflictException('forklift.error.open_critical_faults');
        }

        return $this->transactions->transactional(function () use ($forkliftId, $data, $current): int {
            $this->forklifts->update($forkliftId, $data);

            $takenOutOfService = $current->status === ForkliftStatus::Available && $data->status !== ForkliftStatus::Available;

            return $takenOutOfService ? $this->reservations->cancelFutureForForklift($forkliftId, $this->clock->now()) : 0;
        });
    }

    /**
     * @throws FieldRuleException daty niezgodne z regułami
     * @throws DuplicateValueException numer protokołu już istnieje
     */
    public function addInspection(User $manager, NewTechnicalInspection $inspection): int
    {
        $this->data($manager, $inspection->forkliftId);

        if ($inspection->inspectionDate->format('Y-m-d') > $this->clock->now()->format('Y-m-d')) {
            throw new FieldRuleException('inspection_date', 'udt.error.date_in_future');
        }

        if ($inspection->validUntil <= $inspection->inspectionDate) {
            throw new FieldRuleException('valid_until', 'udt.error.valid_until_before_date');
        }

        return $this->inspections->create($inspection);
    }
}
