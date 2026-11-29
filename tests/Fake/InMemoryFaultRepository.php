<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Entity\FaultPhoto;
use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;
use App\Domain\Query\FaultFilter;
use App\Domain\ReadModel\FaultView;
use App\Domain\ValueObject\NewFault;
use App\Repository\Contract\FaultRepositoryInterface;
use DateTimeImmutable;

final class InMemoryFaultRepository implements FaultRepositoryInterface
{
    /** @var list<NewFault> */
    public array $created = [];

    /** @var array<int, FaultView> */
    public array $views = [];

    /** @var list<FaultPhoto> */
    public array $photos = [];

    public function create(NewFault $fault): int
    {
        $this->created[] = $fault;
        $id = count($this->created);
        $this->views[$id] = new FaultView(
            $id, $fault->forkliftId, sprintf('WD-%02d', $fault->forkliftId), $fault->reportedBy, 'Marek Kowalczyk', null,
            $fault->title, $fault->description, $fault->severity, FaultStatus::Open, new DateTimeImmutable('2026-10-20 08:00'), null, null, null,
        );

        return $id;
    }

    public function addOpen(int $forkliftId, int $reportedBy, FaultSeverity $severity, FaultStatus $status = FaultStatus::Open): int
    {
        return $this->createWithStatus(new NewFault($forkliftId, $reportedBy, 'Usterka', 'Opis usterki', $severity), $status);
    }

    public function addPhoto(int $faultId, string $filePath, string $originalName, string $mimeType, int $sizeBytes): void
    {
        $this->photos[] = new FaultPhoto(count($this->photos) + 1, $faultId, $filePath, $originalName, $mimeType, $sizeBytes);
    }

    public function findView(int $id): ?FaultView
    {
        return $this->views[$id] ?? null;
    }

    public function findViews(?int $reportedBy, FaultFilter $filter): array
    {
        return array_values(array_filter($this->views, static fn (FaultView $f): bool => $reportedBy === null || $f->reportedById === $reportedBy));
    }

    public function findPhotos(int $faultId): array
    {
        return array_values(array_filter($this->photos, static fn (FaultPhoto $p): bool => $p->faultId === $faultId));
    }

    public function findPhoto(int $photoId): ?FaultPhoto
    {
        return $this->photos[$photoId - 1] ?? null;
    }

    public function changeStatus(int $faultId, FaultStatus $status, ?int $resolvedBy, ?string $resolutionNote, ?DateTimeImmutable $resolvedAt): void
    {
        $f = $this->views[$faultId];
        $this->views[$faultId] = new FaultView(
            $f->id, $f->forkliftId, $f->forkliftCode, $f->reportedById, $f->reporterName, $f->inspectionReservationId,
            $f->title, $f->description, $f->severity, $status, $f->createdAt, $resolvedAt,
            $resolvedBy === null ? null : 'Katarzyna Zielińska', $resolutionNote,
        );
    }

    public function countOpenCritical(int $forkliftId): int
    {
        return count(array_filter(
            $this->views,
            static fn (FaultView $f): bool => $f->forkliftId === $forkliftId && $f->severity === FaultSeverity::Critical && !$f->status->isClosed(),
        ));
    }

    private function createWithStatus(NewFault $fault, FaultStatus $status): int
    {
        $id = $this->create($fault);

        if ($status !== FaultStatus::Open) {
            $this->changeStatus($id, $status, null, null, null);
        }

        return $id;
    }
}
