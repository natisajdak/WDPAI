<?php
/**
 * Oś dostępności wózka. Dane dla wybranego dnia pobiera availability.js przez Fetch (GET /api/forklifts/{id}/availability).
 *
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\ForkliftOverview $forklift
 * @var \DateTimeImmutable $today
 */
?>
<section class="availability" aria-labelledby="availability-title"
         data-module="availability"
         data-endpoint="<?= $this->url('/api/forklifts/' . $forklift->id . '/availability') ?>">
    <h2 id="availability-title"><?= $this->t('availability.title') ?></h2>

    <div class="form-field">
        <label for="availability-date"><?= $this->t('availability.day') ?></label>
        <input id="availability-date" type="date" data-availability-date
               value="<?= $this->e($today->format('Y-m-d')) ?>"
               min="<?= $this->e($today->modify('-7 days')->format('Y-m-d')) ?>"
               max="<?= $this->e($today->modify('+14 days')->format('Y-m-d')) ?>">
    </div>

    <p class="availability__status" data-availability-status role="status" aria-live="polite"></p>

    <div class="timeline" data-availability-timeline aria-hidden="true">
        <div class="timeline__track" data-availability-track></div>
        <ol class="timeline__scale">
            <?php foreach ([0, 6, 12, 18, 24] as $hour): ?>
                <li><?= $this->e(sprintf('%02d:00', $hour)) ?></li>
            <?php endforeach; ?>
        </ol>
    </div>

    <ul class="availability__list" data-availability-list></ul>

    <noscript><p class="alert alert--warning"><?= $this->t('availability.noscript') ?></p></noscript>
</section>
