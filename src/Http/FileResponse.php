<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Plik z dysku (np. zdjęcie usterki) wysyłany przez PHP po sprawdzeniu uprawnień.
 */
final class FileResponse extends Response
{
    public function __construct(string $absolutePath, string $mimeType, string $downloadName)
    {
        parent::__construct((string) file_get_contents($absolutePath), 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) filesize($absolutePath),
            // inline: przeglądarka wyświetla obraz; nazwa tylko z bezpiecznych znaków, żeby nie złamać nagłówka.
            'Content-Disposition' => sprintf('inline; filename="%s"', preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName)),
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
