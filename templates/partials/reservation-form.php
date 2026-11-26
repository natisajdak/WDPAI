<?php
/**
 * Formularz rezerwacji wysyłany przez reservation-form.js (Fetch POST /api/reservations), bez przeładowania strony.
 *
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\ForkliftOverview $forklift
 * @var string $min
 * @var string $max
 */

use App\Domain\Policy\ReservationPolicy;
?>
<section class="booking" aria-labelledby="booking-title">
    <h2 id="booking-title"><?= $this->t('booking.title') ?></h2>
    <p><?= $this->t('booking.rules', [
        'min' => ReservationPolicy::MIN_MINUTES,
        'hours' => intdiv(ReservationPolicy::MAX_MINUTES, 60),
        'days' => ReservationPolicy::MAX_DAYS_AHEAD,
    ]) ?></p>

    <form class="booking__form" novalidate
          data-module="reservation-form"
          data-endpoint="/api/reservations"
          data-forklift-id="<?= $this->e($forklift->id) ?>"
          data-min-minutes="<?= $this->e(ReservationPolicy::MIN_MINUTES) ?>"
          data-max-minutes="<?= $this->e(ReservationPolicy::MAX_MINUTES) ?>">

        <?= $this->partial('components/form/field', [
            'name' => 'starts_at',
            'type' => 'datetime-local',
            'labelKey' => 'booking.starts_at',
            'required' => true,
            'attributes' => ['min' => $min, 'max' => $max, 'step' => 900],
        ]) ?>

        <?= $this->partial('components/form/field', [
            'name' => 'ends_at',
            'type' => 'datetime-local',
            'labelKey' => 'booking.ends_at',
            'required' => true,
            'attributes' => ['min' => $min, 'step' => 900],
        ]) ?>

        <p class="booking__message" data-form-message role="status" aria-live="polite"></p>

        <button type="submit" class="button button--primary" data-submit><?= $this->t('booking.submit') ?></button>
    </form>

    <noscript><p class="alert alert--warning"><?= $this->t('booking.noscript') ?></p></noscript>
</section>
