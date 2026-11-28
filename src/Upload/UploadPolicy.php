<?php

declare(strict_types=1);

namespace App\Upload;

use finfo;

/**
 * Reguły przyjmowania zdjęć. Nie ufamy niczemu, co przysłała przeglądarka:
 * typ MIME sprawdzamy po zawartości pliku (finfo), a rozszerzenie musi pasować do tego typu.
 */
final class UploadPolicy
{
    /** Rzeczywisty typ MIME => dozwolone rozszerzenia; pierwsze jest używane przy zapisie. */
    public const ALLOWED_TYPES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    private const MAX_DIMENSION_PX = 10_000;

    public function __construct(
        private readonly int $maxBytes,
        private readonly int $maxFiles = 3,
    ) {
    }

    public function maxBytes(): int
    {
        return $this->maxBytes;
    }

    public function maxFiles(): int
    {
        return $this->maxFiles;
    }

    /**
     * @param list<UploadedFile> $files
     * @return list<ValidatedUpload>
     * @throws UploadRejectedException
     */
    public function validateAll(array $files): array
    {
        if (count($files) > $this->maxFiles) {
            throw new UploadRejectedException('upload.error.too_many', ['max' => $this->maxFiles]);
        }

        return array_map($this->validate(...), $files);
    }

    /**
     * @throws UploadRejectedException
     */
    public function validate(UploadedFile $file): ValidatedUpload
    {
        $name = ['name' => $file->safeDisplayName()];

        match ($file->error) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => throw new UploadRejectedException('upload.error.too_large', $name + ['max' => $this->maxMegabytes()]),
            default => throw new UploadRejectedException('upload.error.failed', $name),
        };

        if ($file->size <= 0 || !is_file($file->tmpPath)) {
            throw new UploadRejectedException('upload.error.failed', $name);
        }

        if ($file->size > $this->maxBytes || filesize($file->tmpPath) > $this->maxBytes) {
            throw new UploadRejectedException('upload.error.too_large', $name + ['max' => $this->maxMegabytes()]);
        }

        // Typ z zawartości pliku, a nie z nagłówka przeglądarki ani z rozszerzenia.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file->tmpPath);
        $allowedExtensions = self::ALLOWED_TYPES[$mime] ?? null;

        if ($allowedExtensions === null) {
            throw new UploadRejectedException('upload.error.type', $name);
        }

        if (!in_array($file->clientExtension(), $allowedExtensions, true)) {
            throw new UploadRejectedException('upload.error.extension', $name);
        }

        // Dodatkowo plik musi dać się odczytać jako obraz o rozsądnych wymiarach.
        $size = @getimagesize($file->tmpPath);

        if ($size === false || $size[0] < 1 || $size[1] < 1 || $size[0] > self::MAX_DIMENSION_PX || $size[1] > self::MAX_DIMENSION_PX) {
            throw new UploadRejectedException('upload.error.not_image', $name);
        }

        return new ValidatedUpload($file, $mime, $allowedExtensions[0]);
    }

    private function maxMegabytes(): int
    {
        return intdiv($this->maxBytes, 1024 * 1024);
    }
}
