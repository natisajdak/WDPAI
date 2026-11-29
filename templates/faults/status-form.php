<?php
/**
 * Zmiana statusu usterki przez kierownika. fault-status.js wysyła ją przez Fetch (POST /api/faults/{id}/status)
 * i aktualizuje stronę bez przeładowania.
 *
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\FaultView $fault
 */

$options = [];
foreach ($fault->status->allowedTransitions() as $status) {
    $options[$status->value] = $this->translate($status->labelKey());
}
?>
<section class="fault-status" aria-labelledby="fault-status-title" <?= $options === [] ? 'hidden' : '' ?>>
    <h2 id="fault-status-title"><?= $this->t('fault.change_status') ?></h2>

    <form novalidate data-module="fault-status" data-endpoint="<?= $this->url('/api/faults/' . $fault->id . '/status') ?>">
        <?= $this->partial('components/form/select', [
            'name' => 'status',
            'labelKey' => 'fault.new_status',
            'options' => $options,
        ]) ?>

        <?= $this->partial('components/form/textarea', [
            'name' => 'resolution_note',
            'labelKey' => 'fault.resolution_note_field',
            'maxLength' => 1000,
            'rows' => 3,
        ]) ?>

        <p class="fault-status__message" data-form-message role="status" aria-live="polite"></p>

        <button type="submit" class="button button--primary" data-submit><?= $this->t('fault.change_status_submit') ?></button>
    </form>

    <noscript><p class="alert alert--warning"><?= $this->t('fault.status_noscript') ?></p></noscript>
</section>
