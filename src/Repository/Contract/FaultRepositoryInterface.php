<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\FaultPhoto;
use App\Domain\Enum\FaultStatus;
use App\Domain\Query\FaultFilter;
use App\Domain\ReadModel\FaultView;
use App\Domain\ValueObject\NewFault;
use DateTimeImmutable;

interface FaultRepositoryInterface
{
    /**
     * Usterka CRITICAL uruchamia w bazie wyzwalacz trg_faults_critical_after_insert (wyłączenie wózka).
     *
     * @return int id usterki
     */
    public function create(NewFault $fault): int;

    public function addPhoto(int $faultId, string $filePath, string $originalName, string $mimeType, int $sizeBytes): void;

    public function findView(int $id): ?FaultView;

    /**
     * @param int|null $reportedBy null = zgłoszenia wszystkich (widok kierownika)
     * @return list<FaultView>
     */
    public function findViews(?int $reportedBy, FaultFilter $filter): array;

    /**
     * @return list<FaultPhoto>
     */
    public function findPhotos(int $faultId): array;

    public function findPhoto(int $photoId): ?FaultPhoto;

    public function changeStatus(int $faultId, FaultStatus $status, ?int $resolvedBy, ?string $resolutionNote, ?DateTimeImmutable $resolvedAt): void;

    public function countOpenCritical(int $forkliftId): int;
}
