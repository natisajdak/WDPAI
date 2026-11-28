<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Exception\EntityNotFoundException;
use App\Http\Exception\NotFoundException;
use App\Http\FileResponse;
use App\Http\Request;
use App\Http\Response;
use App\Service\FaultService;
use App\Upload\FileStorage;
use App\View\View;

/**
 * GET /fault-photos/{id}: zdjęcia leżą poza public/, więc są wysyłane przez PHP i tylko osobom,
 * które mogą oglądać dane zgłoszenie.
 */
final class FaultPhotoController extends AbstractController
{
    public function __construct(
        View $view,
        private readonly FaultService $faults,
        private readonly FileStorage $storage,
    ) {
        parent::__construct($view);
    }

    public function show(Request $request): Response
    {
        try {
            $photo = $this->faults->photo($this->user($request), $request->idParam());
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }

        $path = $this->storage->absolutePath($photo->filePath) ?? throw new NotFoundException('error.photo_not_found');

        return new FileResponse($path, $photo->mimeType, $photo->originalName);
    }
}
