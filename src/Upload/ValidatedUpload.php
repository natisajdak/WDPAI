<?php

declare(strict_types=1);

namespace App\Upload;

/**
 * Plik, który przeszedł UploadPolicy: znamy jego rzeczywisty typ MIME i rozszerzenie, pod którym go zapiszemy.
 */
final class ValidatedUpload
{
    public function __construct(
        public readonly UploadedFile $file,
        public readonly string $mimeType,
        public readonly string $extension,
    ) {
    }
}
