<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\AbstractController;
use App\Domain\Enum\FaultStatus;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\FaultRuleException;
use App\Domain\Exception\StateConflictException;
use App\Http\Exception\ConflictException;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Service\FaultService;
use App\Validation\Rule\InList;
use App\Validation\Rule\Length;
use App\Validation\Rule\Required;
use App\Validation\ValidationException;
use App\Validation\Validator;
use App\View\View;

/**
 * POST /api/faults/{id}/status (JSON, tylko ADMIN): zmiana statusu usterki bez przeładowania strony.
 * Odpowiedzi: 200, 403, 404, 409 (niedozwolone przejście), 422 (zły status albo brak notatki przy zamknięciu).
 */
final class FaultApiController extends AbstractController
{
    public function __construct(
        View $view,
        private readonly FaultService $faults,
        private readonly Validator $validator,
        private readonly Translator $translator,
    ) {
        parent::__construct($view);
    }

    public function changeStatus(Request $request): Response
    {
        $result = $this->validator->validate($request->all(), [
            'status' => [new Required(), InList::fromEnum(FaultStatus::class)],
            'resolution_note' => [new Length(max: 1000)],
        ]);
        $result->throwIfInvalid();
        $data = $result->validated();

        try {
            $change = $this->faults->changeStatus(
                $this->user($request),
                $request->idParam(),
                FaultStatus::from((string) $data['status']),
                $data['resolution_note'] === null ? null : (string) $data['resolution_note'],
            );
        } catch (FaultRuleException $e) {
            throw new ValidationException([$e->field => $this->translator->trans($e->messageKey, $e->params)]);
        } catch (StateConflictException $e) {
            throw new ConflictException($e->messageKey);
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }

        $fault = $change->fault;

        return $this->json([
            'id' => $fault->id,
            'status' => $fault->status->value,
            'status_label' => $this->translator->trans($fault->status->labelKey()),
            'allowed' => array_map(fn (FaultStatus $status): array => [
                'value' => $status->value,
                'label' => $this->translator->trans($status->labelKey()),
            ], $fault->status->allowedTransitions()),
            'resolved_at' => $fault->resolvedAt?->format($this->translator->trans('format.datetime')),
            'resolver' => $fault->resolverName,
            'resolution_note' => $fault->resolutionNote,
            'forklift_restored' => $change->forkliftRestored,
            'message' => $this->translator->trans($change->forkliftRestored ? 'fault.status_changed_restored' : 'fault.status_changed'),
        ]);
    }
}
