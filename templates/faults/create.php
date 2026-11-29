<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\ForkliftOverview $forklift
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var list<\App\Domain\Enum\FaultSeverity> $severities
 * @var int $maxBytes
 * @var int $maxFiles
 * @var string $accept
 */

$severityOptions = [];
foreach ($severities as $severity) {
    $severityOptions[$severity->value] = $this->translate($severity->labelKey()) . ' – ' . $this->translate($severity->labelKey() . '_hint');
}

$photosError = $errors['photos'] ?? null;
?>
<section aria-labelledby="fault-create-title">
    <p><a href="<?= $this->url('/forklifts/' . $forklift->id) ?>"><?= $this->t('fault.back_to_forklift', ['forklift' => $forklift->internalCode]) ?></a></p>

    <h1 id="fault-create-title"><?= $this->t('fault.create_heading', ['forklift' => $forklift->internalCode]) ?></h1>
    <p><?= $this->e($forklift->manufacturer . ' ' . $forklift->modelName) ?></p>

    <?php if ($errors !== []): ?>
        <div class="alert alert--error" role="alert"><?= $this->t('error.validation') ?></div>
    <?php endif; ?>

    <form method="post" action="/faults" enctype="multipart/form-data" novalidate
          data-module="fault-form" data-max-bytes="<?= $this->e($maxBytes) ?>" data-max-files="<?= $this->e($maxFiles) ?>">
        <?= $this->csrfField() ?>
        <input type="hidden" name="forklift_id" value="<?= $this->e($forklift->id) ?>">

        <?= $this->partial('components/form/field', [
            'name' => 'title',
            'labelKey' => 'fault.title',
            'value' => (string) ($old['title'] ?? ''),
            'error' => $errors['title'] ?? null,
            'required' => true,
            'attributes' => ['maxlength' => 150],
        ]) ?>

        <?= $this->partial('components/form/textarea', [
            'name' => 'description',
            'labelKey' => 'fault.description',
            'value' => (string) ($old['description'] ?? ''),
            'error' => $errors['description'] ?? null,
            'required' => true,
            'maxLength' => 2000,
            'rows' => 5,
        ]) ?>

        <?= $this->partial('components/form/select', [
            'name' => 'severity',
            'labelKey' => 'fault.severity',
            'options' => $severityOptions,
            'selected' => $old['severity'] ?? 'MEDIUM',
            'error' => $errors['severity'] ?? null,
        ]) ?>

        <div class="form-field<?= $photosError !== null ? ' form-field--invalid' : '' ?>">
            <label for="field-photos"><?= $this->t('fault.photos') ?></label>
            <p class="form-field__hint" id="field-photos-hint">
                <?= $this->t('fault.photos_hint', ['max' => $maxFiles, 'size' => intdiv($maxBytes, 1024 * 1024)]) ?>
            </p>
            <input id="field-photos" name="photos[]" type="file" multiple accept="<?= $this->e($accept) ?>"
                   aria-describedby="field-photos-hint<?= $photosError !== null ? ' field-photos-error' : '' ?>"
                   <?= $photosError !== null ? 'aria-invalid="true"' : '' ?>>
            <?php if ($photosError !== null): ?>
                <p class="form-field__error" id="field-photos-error"><?= $this->e($photosError) ?></p>
            <?php endif; ?>
            <ul class="photo-preview" data-photo-preview aria-live="polite"></ul>
        </div>

        <button type="submit" class="button button--primary"><?= $this->t('fault.submit') ?></button>
    </form>
</section>
