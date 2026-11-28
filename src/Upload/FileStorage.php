<?php

declare(strict_types=1);

namespace App\Upload;

use RuntimeException;

/**
 * Zapis plików w storage/uploads (poza public/, więc serwer WWW nie poda ich bezpośrednio
 * i nie wykona jako skryptu). Do bazy trafia tylko ścieżka względna zwrócona przez store().
 */
final class FileStorage
{
    public function __construct(private readonly string $rootPath)
    {
    }

    /**
     * @return string ścieżka względna, np. faults/2026/10/3f9c…a1.jpg
     */
    public function store(ValidatedUpload $upload, string $directory): string
    {
        // Losowa nazwa: nie da się jej zgadnąć ani nadpisać nią innego pliku, a nazwa od użytkownika nie trafia na dysk.
        $relativePath = sprintf('%s/%s/%s.%s', trim($directory, '/'), date('Y/m'), bin2hex(random_bytes(16)), $upload->extension);
        $target = $this->rootPath . '/' . $relativePath;

        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0750, true) && !is_dir(dirname($target))) {
            throw new RuntimeException(sprintf('Nie można utworzyć katalogu %s.', dirname($relativePath)));
        }

        // move_uploaded_file przyjmie tylko plik, który naprawdę przyszedł w tym żądaniu HTTP.
        if (!move_uploaded_file($upload->file->tmpPath, $target)) {
            throw new RuntimeException('Nie udało się zapisać przesłanego pliku.');
        }

        chmod($target, 0640);

        return $relativePath;
    }

    /**
     * Ścieżka bezwzględna pliku z bazy, z ochroną przed wyjściem poza katalog uploadów (np. "../../.env").
     */
    public function absolutePath(string $relativePath): ?string
    {
        $root = realpath($this->rootPath);
        $path = realpath($this->rootPath . '/' . $relativePath);

        if ($root === false || $path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            return null;
        }

        return $path;
    }

    public function delete(string $relativePath): void
    {
        $path = $this->absolutePath($relativePath);

        if ($path !== null) {
            unlink($path);
        }
    }
}
