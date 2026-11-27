<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Entity\ChecklistItem;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\ReservationConflictException;
use App\Domain\ReadModel\InspectionContext;
use App\Domain\ValueObject\InspectionAnswer;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Security\SessionInterface;
use App\Service\InspectionService;
use App\Validation\Rule\InList;
use App\Validation\Rule\Length;
use App\Validation\Rule\Required;
use App\Validation\Validator;
use App\View\View;

/**
 * GET/POST /reservations/{id}/inspection: checklista kontroli przed jazdą albo jej zapisany wynik.
 */
final class InspectionController extends AbstractController
{
    public const COMMENT_MAX_LENGTH = 500;
    public const NOTES_MAX_LENGTH = 1000;

    public function __construct(
        View $view,
        private readonly InspectionService $inspections,
        private readonly Validator $validator,
        private readonly Translator $translator,
        private readonly SessionInterface $session,
    ) {
        parent::__construct($view);
    }

    public function show(Request $request): Response
    {
        return $this->renderPage($this->context($request));
    }

    public function store(Request $request): Response
    {
        $context = $this->context($request);
        $pageUrl = sprintf('/reservations/%d/inspection', $context->reservation->id);

        if (!$context->canSubmit()) {
            $this->session->flash('error', $this->translator->trans($context->blockReason ?? 'inspection.error.already_done'));

            return $this->redirect($pageUrl);
        }

        [$answers, $errors, $old] = $this->parseAnswers($context->checklist, $request);

        if ($errors !== []) {
            return $this->renderPage($context, $errors, $old, 422);
        }

        try {
            $outcome = $this->inspections->submit($this->user($request), $context->reservation->id, $answers, $old['notes'] ?? null);
        } catch (ReservationConflictException $e) {
            $this->session->flash('error', $this->translator->trans($e->messageKey));

            return $this->redirect($pageUrl);
        }

        match (true) {
            $outcome->forkliftDisabled() => $this->session->flash('warning', $this->translator->trans('inspection.saved_forklift_disabled')),
            $outcome->faultSeverity !== null => $this->session->flash('warning', $this->translator->trans('inspection.saved_with_fault')),
            default => $this->session->flash('success', $this->translator->trans('inspection.saved_ok')),
        };

        return $this->redirect($pageUrl);
    }

    private function context(Request $request): InspectionContext
    {
        try {
            return $this->inspections->context($this->user($request), $request->idParam());
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }
    }

    /**
     * Pola formularza: item_{id} = ok|nok, comment_{id} = opis (wymagany przy nok), notes = uwagi ogólne.
     *
     * @param list<ChecklistItem> $checklist
     * @return array{0: list<InspectionAnswer>, 1: array<string, string>, 2: array<string, mixed>}
     */
    private function parseAnswers(array $checklist, Request $request): array
    {
        $rules = ['notes' => [new Length(max: self::NOTES_MAX_LENGTH)]];

        foreach ($checklist as $item) {
            $rules['item_' . $item->id] = [new Required(), new InList(['ok', 'nok'])];
            $rules['comment_' . $item->id] = [new Length(max: self::COMMENT_MAX_LENGTH)];
        }

        $result = $this->validator->validate($request->all(), $rules);
        $errors = $result->errors();
        $data = $result->validated();
        $answers = [];

        foreach ($checklist as $item) {
            $statusField = 'item_' . $item->id;
            $commentField = 'comment_' . $item->id;
            $failed = ($data[$statusField] ?? null) === 'nok';

            if ($failed && $data[$commentField] === null && !isset($errors[$commentField])) {
                $errors[$commentField] = $this->translator->trans('inspection.error.comment_required');
            }

            if (!isset($errors[$statusField]) && !isset($errors[$commentField])) {
                $answers[] = new InspectionAnswer($item->id, !$failed, $failed ? (string) $data[$commentField] : null);
            }
        }

        return [$answers, $errors, $data];
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function renderPage(InspectionContext $context, array $errors = [], array $old = [], int $status = 200): Response
    {
        return $this->render('inspections/show', [
            'titleKey' => 'inspection.title',
            'context' => $context,
            'errors' => $errors,
            'old' => $old,
            'commentMaxLength' => self::COMMENT_MAX_LENGTH,
            'notesMaxLength' => self::NOTES_MAX_LENGTH,
        ], $status);
    }
}
