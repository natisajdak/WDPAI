<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Core\Clock;
use App\Domain\Entity\ForkliftModel;
use App\Domain\Entity\Warehouse;
use App\Domain\Enum\ForkliftStatus;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\FieldRuleException;
use App\Domain\Exception\StateConflictException;
use App\Domain\ValueObject\ForkliftData;
use App\Domain\ValueObject\NewTechnicalInspection;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Security\SessionInterface;
use App\Service\ForkliftAdminService;
use App\Service\ForkliftService;
use App\Validation\Rule\DateFormat;
use App\Validation\Rule\InList;
use App\Validation\Rule\IntRange;
use App\Validation\Rule\Length;
use App\Validation\Rule\Pattern;
use App\Validation\Rule\Required;
use App\Validation\Validator;
use App\View\View;
use DateTimeImmutable;

/**
 * Panel kierownika: dodawanie i edycja wózków (/admin/forklifts…) oraz rejestr badań UDT (/admin/forklifts/{id}/udt).
 * Dostęp ogranicza RoleMiddleware:ADMIN, a serwis dodatkowo sprawdza uprawnienie ManageFleet.
 */
final class ForkliftAdminController extends AbstractController
{
    private const OLDEST_PRODUCTION_YEAR = 1950;

    public function __construct(
        View $view,
        private readonly ForkliftAdminService $admin,
        private readonly ForkliftService $forklifts,
        private readonly Validator $validator,
        private readonly Translator $translator,
        private readonly SessionInterface $session,
        private readonly Clock $clock,
    ) {
        parent::__construct($view);
    }

    public function create(Request $request): Response
    {
        return $this->renderForm(null, [], ['status' => ForkliftStatus::Available->value, 'production_year' => $this->clock->now()->format('Y')]);
    }

    public function store(Request $request): Response
    {
        [$data, $errors, $old] = $this->parseForm($request);

        if ($data === null) {
            return $this->renderForm(null, $errors, $old, 422);
        }

        try {
            $id = $this->admin->create($this->user($request), $data);
        } catch (DuplicateValueException $e) {
            return $this->renderForm(null, [$e->field => $this->translator->trans('validation.duplicate')], $old, 422);
        }

        $this->session->flash('success', $this->translator->trans('admin.forklifts.created', ['code' => $data->internalCode]));

        return $this->redirect('/forklifts/' . $id);
    }

    public function edit(Request $request): Response
    {
        $id = $request->idParam();
        $data = $this->dataOrNotFound($request, $id);

        return $this->renderForm($id, [], [
            'model_id' => $data->modelId,
            'warehouse_id' => $data->warehouseId,
            'internal_code' => $data->internalCode,
            'serial_number' => $data->serialNumber,
            'production_year' => $data->productionYear,
            'status' => $data->status->value,
        ]);
    }

    public function update(Request $request): Response
    {
        $id = $request->idParam();
        $this->dataOrNotFound($request, $id);
        [$data, $errors, $old] = $this->parseForm($request);

        if ($data === null) {
            return $this->renderForm($id, $errors, $old, 422);
        }

        try {
            $cancelled = $this->admin->update($this->user($request), $id, $data);
        } catch (DuplicateValueException $e) {
            return $this->renderForm($id, [$e->field => $this->translator->trans('validation.duplicate')], $old, 422);
        } catch (StateConflictException $e) {
            return $this->renderForm($id, ['status' => $this->translator->trans($e->messageKey)], $old, 422);
        }

        $this->session->flash('success', $cancelled > 0
            ? $this->translator->trans('admin.forklifts.updated_cancelled', ['count' => $cancelled])
            : $this->translator->trans('admin.forklifts.updated'));

        return $this->redirect('/forklifts/' . $id);
    }

    public function inspections(Request $request): Response
    {
        $id = $request->idParam();
        $this->dataOrNotFound($request, $id);
        $today = $this->clock->now();

        return $this->renderInspections($id, [], [
            'inspection_date' => $today->format('Y-m-d'),
            'valid_until' => $today->modify('+1 year')->format('Y-m-d'),
        ]);
    }

    public function storeInspection(Request $request): Response
    {
        $id = $request->idParam();
        $this->dataOrNotFound($request, $id);

        $result = $this->validator->validate($request->all(), [
            'inspection_date' => [new Required(), new DateFormat(DateFormat::DATE)],
            'valid_until' => [new Required(), new DateFormat(DateFormat::DATE)],
            'protocol_number' => [new Required(), new Length(3, 50)],
            'notes' => [new Length(max: 500)],
        ]);
        $old = $result->validated();

        if (!$result->isValid()) {
            return $this->renderInspections($id, $result->errors(), $old, 422);
        }

        try {
            $this->admin->addInspection($this->user($request), new NewTechnicalInspection(
                forkliftId: $id,
                inspectionDate: new DateTimeImmutable((string) $old['inspection_date']),
                validUntil: new DateTimeImmutable((string) $old['valid_until']),
                protocolNumber: (string) $old['protocol_number'],
                notes: $old['notes'] === null ? null : (string) $old['notes'],
            ));
        } catch (FieldRuleException $e) {
            return $this->renderInspections($id, [$e->field => $this->translator->trans($e->messageKey, $e->params)], $old, 422);
        } catch (DuplicateValueException $e) {
            return $this->renderInspections($id, [$e->field => $this->translator->trans('validation.duplicate')], $old, 422);
        }

        $this->session->flash('success', $this->translator->trans('udt.created'));

        return $this->redirect(sprintf('/admin/forklifts/%d/udt', $id));
    }

    /**
     * @return array{0: ?ForkliftData, 1: array<string, string>, 2: array<string, mixed>}
     */
    private function parseForm(Request $request): array
    {
        $input = $request->all();
        // Kody wózków trzymamy wielkimi literami, więc „wd-09” i „WD-09” to ten sam kod.
        $input['internal_code'] = mb_strtoupper(trim((string) ($input['internal_code'] ?? '')));

        $result = $this->validator->validate($input, [
            'model_id' => [new Required(), new InList(array_map(static fn (ForkliftModel $m): int => $m->id, $this->admin->models()))],
            'warehouse_id' => [new InList(array_map(static fn (Warehouse $w): int => $w->id, $this->forklifts->warehouses()))],
            'internal_code' => [new Required(), new Length(2, 20), new Pattern('/^[A-Z0-9-]+$/', 'validation.code_format')],
            'serial_number' => [new Required(), new Length(3, 50)],
            'production_year' => [new Required(), new IntRange(self::OLDEST_PRODUCTION_YEAR, (int) $this->clock->now()->format('Y'))],
            'status' => [new Required(), InList::fromEnum(ForkliftStatus::class)],
        ]);
        $old = $result->validated();

        if (!$result->isValid()) {
            return [null, $result->errors(), $old];
        }

        return [new ForkliftData(
            modelId: (int) $old['model_id'],
            warehouseId: $old['warehouse_id'] === null ? null : (int) $old['warehouse_id'],
            internalCode: (string) $old['internal_code'],
            serialNumber: (string) $old['serial_number'],
            productionYear: (int) $old['production_year'],
            status: ForkliftStatus::from((string) $old['status']),
        ), [], $old];
    }

    private function dataOrNotFound(Request $request, int $id): ForkliftData
    {
        try {
            return $this->admin->data($this->user($request), $id);
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function renderForm(?int $forkliftId, array $errors, array $old, int $status = 200): Response
    {
        return $this->render('admin/forklifts/form', [
            'titleKey' => $forkliftId === null ? 'admin.forklifts.create_title' : 'admin.forklifts.edit_title',
            'forkliftId' => $forkliftId,
            'errors' => $errors,
            'old' => $old,
            'models' => $this->admin->models(),
            'warehouses' => $this->forklifts->warehouses(),
            'statuses' => ForkliftStatus::cases(),
            'maxYear' => (int) $this->clock->now()->format('Y'),
        ], $status);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function renderInspections(int $forkliftId, array $errors, array $old, int $status = 200): Response
    {
        return $this->render('admin/forklifts/udt', [
            'titleKey' => 'udt.title',
            'forklift' => $this->forklifts->find($forkliftId) ?? throw new NotFoundException('error.forklift_not_found'),
            'inspections' => $this->forklifts->inspectionHistory($forkliftId),
            'errors' => $errors,
            'old' => $old,
            'today' => $this->clock->now(),
        ], $status);
    }
}
