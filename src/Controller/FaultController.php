<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\FaultRuleException;
use App\Domain\Query\FaultFilter;
use App\Domain\Query\InvalidFilterException;
use App\Domain\ReadModel\ForkliftOverview;
use App\Http\Exception\BadRequestException;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Security\Ability;
use App\Security\Authorization;
use App\Security\SessionInterface;
use App\Service\FaultService;
use App\Service\ForkliftService;
use App\Upload\UploadedFile;
use App\Upload\UploadPolicy;
use App\Validation\Rule\InList;
use App\Validation\Rule\Length;
use App\Validation\Rule\Required;
use App\Validation\Validator;
use App\View\View;

final class FaultController extends AbstractController
{
    public function __construct(
        View $view,
        private readonly FaultService $faults,
        private readonly ForkliftService $forklifts,
        private readonly UploadPolicy $uploadPolicy,
        private readonly Authorization $authorization,
        private readonly Validator $validator,
        private readonly Translator $translator,
        private readonly SessionInterface $session,
    ) {
        parent::__construct($view);
    }

    /**
     * GET /faults?status=&severity=&forklift=
     */
    public function index(Request $request): Response
    {
        try {
            $filter = FaultFilter::fromQuery($request->queryParams());
        } catch (InvalidFilterException) {
            throw new BadRequestException('error.invalid_filter');
        }

        $user = $this->user($request);

        return $this->render('faults/index', [
            'titleKey' => 'faults.title',
            'filter' => $filter,
            'faults' => $this->faults->list($user, $filter),
            'statuses' => FaultStatus::cases(),
            'severities' => FaultSeverity::cases(),
            'showReporter' => $this->authorization->can($user, Ability::HandleFaults),
        ]);
    }

    /**
     * GET /faults/new?forklift={id}
     */
    public function create(Request $request): Response
    {
        return $this->renderForm($this->forkliftFromQuery($request));
    }

    /**
     * POST /faults (multipart/form-data: pola formularza + zdjęcia photos[])
     */
    public function store(Request $request): Response
    {
        $result = $this->validator->validate($request->all(), [
            'forklift_id' => [new Required()],
            'title' => [new Required(), new Length(5, 150)],
            'description' => [new Required(), new Length(10, 2000)],
            'severity' => [new Required(), InList::fromEnum(FaultSeverity::class)],
        ]);
        $data = $result->validated();
        $forklift = $this->forklifts->find($this->positiveInt($data['forklift_id'])) ?? throw new NotFoundException('error.forklift_not_found');

        if (!$result->isValid()) {
            return $this->renderForm($forklift, $result->errors(), $data, 422);
        }

        try {
            $fault = $this->faults->report(
                $this->user($request),
                $forklift->id,
                (string) $data['title'],
                (string) $data['description'],
                FaultSeverity::from((string) $data['severity']),
                UploadedFile::listFromRequest($request->files(), 'photos'),
            );
        } catch (FaultRuleException $e) {
            return $this->renderForm($forklift, [$e->field => $this->translator->trans($e->messageKey, $e->params)], $data, 422);
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }

        $critical = $fault->severity === FaultSeverity::Critical;
        $this->session->flash($critical ? 'warning' : 'success', $this->translator->trans($critical ? 'fault.reported_critical' : 'fault.reported'));

        return $this->redirect('/faults/' . $fault->id);
    }

    /**
     * GET /faults/{id}: zgłaszający albo kierownik, cudze zgłoszenie operatora daje 403.
     */
    public function show(Request $request): Response
    {
        $user = $this->user($request);

        try {
            $fault = $this->faults->get($user, $request->idParam());
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }

        return $this->render('faults/show', [
            'titleKey' => 'faults.details_title',
            'fault' => $fault,
            'canHandle' => $this->authorization->can($user, Ability::HandleFaults),
        ]);
    }

    private function forkliftFromQuery(Request $request): ForkliftOverview
    {
        return $this->forklifts->find($this->positiveInt($request->query('forklift'))) ?? throw new NotFoundException('error.forklift_not_found');
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? throw new BadRequestException('error.invalid_id') : $int;
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function renderForm(ForkliftOverview $forklift, array $errors = [], array $old = [], int $status = 200): Response
    {
        return $this->render('faults/create', [
            'titleKey' => 'faults.create_title',
            'forklift' => $forklift,
            'errors' => $errors,
            'old' => $old,
            'severities' => FaultSeverity::cases(),
            'maxBytes' => $this->uploadPolicy->maxBytes(),
            'maxFiles' => $this->uploadPolicy->maxFiles(),
            'accept' => implode(',', array_keys(UploadPolicy::ALLOWED_TYPES)),
        ], $status);
    }
}
