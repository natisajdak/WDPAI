<?php
/**
 * Dodawanie (forkliftId = null) i edycja wózka.
 *
 * @var \App\View\View $this
 * @var int|null $forkliftId
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var list<\App\Domain\Entity\ForkliftModel> $models
 * @var list<\App\Domain\Entity\Warehouse> $warehouses
 * @var list<\App\Domain\Enum\ForkliftStatus> $statuses
 * @var int $maxYear
 */

$isNew = $forkliftId === null;

$modelOptions = [];
foreach ($models as $model) {
    $modelOptions[$model->id] = sprintf('%s (%s, %d kg)', $model->displayName(), $this->translate($model->fuelType->labelKey()), $model->maxLoadKg);
}

$warehouseOptions = [];
foreach ($warehouses as $warehouse) {
    $warehouseOptions[$warehouse->id] = $warehouse->name;
}

$statusOptions = [];
foreach ($statuses as $status) {
    $statusOptions[$status->value] = $this->translate($status->labelKey());
}
?>
<section aria-labelledby="forklift-form-title">
    <p>
        <a href="<?= $this->url($isNew ? '/forklifts' : '/forklifts/' . $forkliftId) ?>">
            <?= $this->t($isNew ? 'forklifts.back_to_list' : 'admin.forklifts.back_to_details') ?>
        </a>
    </p>

    <h1 id="forklift-form-title"><?= $this->t($isNew ? 'admin.forklifts.create_title' : 'admin.forklifts.edit_title') ?></h1>

    <?php if ($errors !== []): ?>
        <div class="alert alert--error" role="alert"><?= $this->t('error.validation') ?></div>
    <?php endif; ?>

    <form method="post" action="<?= $this->url($isNew ? '/admin/forklifts' : '/admin/forklifts/' . $forkliftId) ?>" novalidate>
        <?= $this->csrfField() ?>

        <?= $this->partial('components/form/field', [
            'name' => 'internal_code',
            'labelKey' => 'admin.forklifts.internal_code',
            'value' => (string) ($old['internal_code'] ?? ''),
            'error' => $errors['internal_code'] ?? null,
            'required' => true,
            'hintKey' => 'admin.forklifts.internal_code_hint',
            'attributes' => ['maxlength' => 20, 'pattern' => '[A-Za-z0-9\-]+', 'autocapitalize' => 'characters'],
        ]) ?>

        <?= $this->partial('components/form/field', [
            'name' => 'serial_number',
            'labelKey' => 'forklift.serial_number',
            'value' => (string) ($old['serial_number'] ?? ''),
            'error' => $errors['serial_number'] ?? null,
            'required' => true,
            'attributes' => ['maxlength' => 50],
        ]) ?>

        <?= $this->partial('components/form/select', [
            'name' => 'model_id',
            'labelKey' => 'forklift.model',
            'options' => $modelOptions,
            'selected' => $old['model_id'] ?? null,
            'error' => $errors['model_id'] ?? null,
        ]) ?>

        <?= $this->partial('components/form/select', [
            'name' => 'warehouse_id',
            'labelKey' => 'forklift.warehouse',
            'emptyKey' => 'forklift.no_warehouse',
            'options' => $warehouseOptions,
            'selected' => $old['warehouse_id'] ?? null,
            'error' => $errors['warehouse_id'] ?? null,
        ]) ?>

        <?= $this->partial('components/form/field', [
            'name' => 'production_year',
            'type' => 'number',
            'labelKey' => 'forklift.production_year',
            'value' => (string) ($old['production_year'] ?? ''),
            'error' => $errors['production_year'] ?? null,
            'required' => true,
            'attributes' => ['min' => 1950, 'max' => $maxYear, 'inputmode' => 'numeric'],
        ]) ?>

        <?= $this->partial('components/form/select', [
            'name' => 'status',
            'labelKey' => 'filters.status',
            'options' => $statusOptions,
            'selected' => $old['status'] ?? null,
            'error' => $errors['status'] ?? null,
        ]) ?>
        <p class="form-field__hint"><?= $this->t('admin.forklifts.status_hint') ?></p>

        <button type="submit" class="button button--primary"><?= $this->t($isNew ? 'admin.forklifts.create_submit' : 'admin.forklifts.save') ?></button>
    </form>
</section>
