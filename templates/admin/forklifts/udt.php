<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\ForkliftOverview $forklift
 * @var list<\App\Domain\Entity\TechnicalInspection> $inspections
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var \DateTimeImmutable $today
 */
?>
<section aria-labelledby="udt-page-title">
    <p><a href="<?= $this->url('/forklifts/' . $forklift->id) ?>"><?= $this->t('admin.forklifts.back_to_details') ?></a></p>

    <h1 id="udt-page-title"><?= $this->t('udt.heading', ['forklift' => $forklift->internalCode]) ?></h1>
    <p>
        <?= $this->t('forklift.udt_valid_until') ?>: <strong><?= $this->date($forklift->udtValidUntil) ?></strong>
        <?php if (!$forklift->isUdtValid): ?>
            <span class="badge badge--danger"><?= $this->t('forklift.udt_expired') ?></span>
        <?php endif; ?>
    </p>

    <h2><?= $this->t('udt.add_title') ?></h2>

    <?php if ($errors !== []): ?>
        <div class="alert alert--error" role="alert"><?= $this->t('error.validation') ?></div>
    <?php endif; ?>

    <form method="post" action="<?= $this->url('/admin/forklifts/' . $forklift->id . '/udt') ?>" novalidate>
        <?= $this->csrfField() ?>

        <?= $this->partial('components/form/field', [
            'name' => 'protocol_number',
            'labelKey' => 'forklift.udt.protocol',
            'value' => (string) ($old['protocol_number'] ?? ''),
            'error' => $errors['protocol_number'] ?? null,
            'required' => true,
            'attributes' => ['maxlength' => 50],
        ]) ?>

        <?= $this->partial('components/form/field', [
            'name' => 'inspection_date',
            'type' => 'date',
            'labelKey' => 'forklift.udt.date',
            'value' => (string) ($old['inspection_date'] ?? ''),
            'error' => $errors['inspection_date'] ?? null,
            'required' => true,
            'attributes' => ['max' => $today->format('Y-m-d')],
        ]) ?>

        <?= $this->partial('components/form/field', [
            'name' => 'valid_until',
            'type' => 'date',
            'labelKey' => 'forklift.udt.valid_until',
            'value' => (string) ($old['valid_until'] ?? ''),
            'error' => $errors['valid_until'] ?? null,
            'required' => true,
            'hintKey' => 'udt.valid_until_hint',
        ]) ?>

        <?= $this->partial('components/form/textarea', [
            'name' => 'notes',
            'labelKey' => 'forklift.udt.notes',
            'value' => (string) ($old['notes'] ?? ''),
            'error' => $errors['notes'] ?? null,
            'maxLength' => 500,
        ]) ?>

        <button type="submit" class="button button--primary"><?= $this->t('udt.submit') ?></button>
    </form>

    <h2><?= $this->t('forklift.udt_history') ?></h2>
    <?= $this->partial('partials/udt-table', ['inspections' => $inspections]) ?>
</section>
