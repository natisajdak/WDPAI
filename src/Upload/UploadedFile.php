<?php

declare(strict_types=1);

namespace App\Upload;

/**
 * Jeden plik z $_FILES. Nazwa od użytkownika służy tylko do wyświetlenia, nigdy jako nazwa pliku na dysku.
 */
final class UploadedFile
{
    public function __construct(
        public readonly string $originalName,
        public readonly string $tmpPath,
        public readonly int $size,
        public readonly int $error,
    ) {
    }

    /**
     * Pliki z pola z atrybutem multiple (name="photos[]"). PHP układa je jako name[i], tmp_name[i]…,
     * a puste pole (brak wybranego pliku) jest pomijane.
     *
     * @param array<string, mixed> $files całe $_FILES
     * @return list<self>
     */
    public static function listFromRequest(array $files, string $field): array
    {
        $entry = $files[$field] ?? null;

        if (!is_array($entry) || !is_array($entry['name'] ?? null)) {
            return [];
        }

        $result = [];

        foreach (array_keys($entry['name']) as $index) {
            $file = new self(
                (string) $entry['name'][$index],
                (string) ($entry['tmp_name'][$index] ?? ''),
                (int) ($entry['size'][$index] ?? 0),
                (int) ($entry['error'][$index] ?? UPLOAD_ERR_NO_FILE),
            );

            if ($file->error !== UPLOAD_ERR_NO_FILE) {
                $result[] = $file;
            }
        }

        return $result;
    }

    /**
     * Rozszerzenie z nazwy pliku od użytkownika (małymi literami) albo pusty tekst.
     */
    public function clientExtension(): string
    {
        return strtolower(pathinfo($this->originalName, PATHINFO_EXTENSION));
    }

    /**
     * Nazwa do wyświetlenia: bez ścieżki, bez znaków sterujących, przycięta do długości kolumny w bazie.
     */
    public function safeDisplayName(): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '', basename($this->originalName)) ?? '';

        return mb_substr($name === '' ? 'photo' : $name, 0, 255);
    }
}
