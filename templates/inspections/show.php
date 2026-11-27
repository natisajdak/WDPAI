<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\InspectionContext $context
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var int $commentMaxLength
 * @var int $notesMaxLength
 */

use App\Domain\Policy\InspectionPolicy;

$forklift = $context->forklift;
$reservation = $context->reservation;
?>
<section aria-labelledby="inspection-title">
    <p><a href="/reservations"><?= $this->t('inspection.back') ?></a></p>

    <h1 id="inspection-title"><?= $this->t('inspection.heading', ['forklift' => $forklift->internalCode]) ?></h1>
    <p>
        <?= $this->e($forklift->manufacturer . ' ' . $forklift->modelName) ?> ·
        <?= $this->t('inspection.reservation_period', ['period' => $this->period($reservation->period)]) ?>
    </p>

    <?php if ($context->result !== null): ?>
        <?= $this->partial('inspections/result', ['result' => $context->result]) ?>

    <?php elseif ($context->blockReason !== null): ?>
        <div class="alert alert--warning" role="status">
            <?= $this->t($context->blockReason, ['time' => $this->dateTime(InspectionPolicy::opensAt($reservation->period))]) ?>
        </div>

    <?php else: ?>
        <p><?= $this->t('inspection.intro') ?></p>

        <?php if ($errors !== []): ?>
            <div class="alert alert--error" role="alert"><?= $this->t('error.validation') ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $this->url('/reservations/' . $reservation->id . '/inspection') ?>"
              class="checklist" novalidate data-module="inspection-form">
            <?= $this->csrfField() ?>

            <?php foreach ($context->checklist as $item):
                $statusName = 'item_' . $item->id;
                $commentName = 'comment_' . $item->id;
                $status = $old[$statusName] ?? null;
                $statusError = $errors[$statusName] ?? null;
                ?>
                <fieldset class="checklist__item" <?= $statusError !== null ? 'aria-describedby="' . $this->e($statusName) . '-error"' : '' ?>>
                    <legend>
                        <?= $this->t($item->labelKey) ?>
                        <?php if ($item->isCritical): ?>
                            <span class="badge badge--danger"><?= $this->t('inspection.critical') ?></span>
                        <?php endif; ?>
                    </legend>

                    <div class="radio-group">
                        <?php foreach (['ok' => 'inspection.answer_ok', 'nok' => 'inspection.answer_nok'] as $value => $labelKey): ?>
                            <label class="radio">
                                <input type="radio" name="<?= $this->e($statusName) ?>" value="<?= $value ?>" required
                                       <?= $status === $value ? 'checked' : '' ?>
                                       <?= $statusError !== null ? 'aria-invalid="true"' : '' ?>>
                                <?= $this->t($labelKey) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($statusError !== null): ?>
                        <p class="form-field__error" id="<?= $this->e($statusName) ?>-error"><?= $this->e($statusError) ?></p>
                    <?php endif; ?>

                    <?= $this->partial('components/form/textarea', [
                        'name' => $commentName,
                        'labelKey' => 'inspection.comment',
                        'value' => $old[$commentName] ?? '',
                        'error' => $errors[$commentName] ?? null,
                        'required' => true,
                        'maxLength' => $commentMaxLength,
                        'rows' => 2,
                        // Bez JS pole jest zawsze widoczne; JS ukrywa je, dopóki nie wybrano „NIE OK”.
                        'wrapperAttributes' => ['data-comment-for' => $statusName],
                    ]) ?>
                </fieldset>
            <?php endforeach; ?>

            <?= $this->partial('components/form/textarea', [
                'name' => 'notes',
                'labelKey' => 'inspection.notes',
                'value' => $old['notes'] ?? '',
                'error' => $errors['notes'] ?? null,
                'maxLength' => $notesMaxLength,
            ]) ?>

            <button type="submit" class="button button--primary"><?= $this->t('inspection.submit') ?></button>
        </form>
    <?php endif; ?>
</section>
