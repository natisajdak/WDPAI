<?php

declare(strict_types=1);

namespace App\Domain\ReadModel;

use App\Domain\Entity\FaultPhoto;
use App\Domain\Entity\User;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;
use DateTimeImmutable;

/**
 * Usterka z danymi wózka, zgłaszającego i osoby zamykającej (JOIN faults + forklifts + users).
 */
final class FaultView
{
    /**
     * @param list<FaultPhoto> $photos uzupełniane tylko w widoku szczegółów
     */
    public function __construct(
        public readonly int $id,
        public readonly int $forkliftId,
        public readonly string $forkliftCode,
        public readonly ?int $reportedById,
        public readonly ?string $reporterName,
        public readonly ?int $inspectionReservationId,
        public readonly string $title,
        public readonly string $description,
        public readonly FaultSeverity $severity,
        public readonly FaultStatus $status,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $resolvedAt,
        public readonly ?string $resolverName,
        public readonly ?string $resolutionNote,
        public readonly array $photos = [],
    ) {
    }

    public function isReportedBy(User $user): bool
    {
        return $this->reportedById === $user->id;
    }

    /**
     * @param list<FaultPhoto> $photos
     */
    public function withPhotos(array $photos): self
    {
        return new self(
            $this->id, $this->forkliftId, $this->forkliftCode, $this->reportedById, $this->reporterName,
            $this->inspectionReservationId, $this->title, $this->description, $this->severity, $this->status,
            $this->createdAt, $this->resolvedAt, $this->resolverName, $this->resolutionNote, $photos,
        );
    }
}
