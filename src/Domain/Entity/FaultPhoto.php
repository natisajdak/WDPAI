<?php

declare(strict_types=1);

namespace App\Domain\Entity;

/**
 * Zdjęcie usterki. W bazie jest tylko ścieżka względna pliku w katalogu uploadów, nigdy jego zawartość.
 */
final class FaultPhoto
{
    public function __construct(
        public readonly int $id,
        public readonly int $faultId,
        public readonly string $filePath,
        public readonly string $originalName,
        public readonly string $mimeType,
        public readonly int $sizeBytes,
    ) {
    }
}
