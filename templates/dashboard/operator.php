<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\Entity\User $user
 * @var list<\App\Domain\ReadModel\ForkliftOverview> $bookable
 * @var list<\App\Domain\ReadModel\ReservationView> $upcoming
 * @var \DateTimeImmutable $now
 */
?>
<section aria-labelledby="dashboard-title">
    <h1 id="dashboard-title"><?= $this->t('dashboard.greeting', ['name' => $user->firstName]) ?></h1>
    <p><?= $this->t('dashboard.last_login', ['date' => $this->dateTime($user->lastLoginAt)]) ?></p>
</section>

<section aria-labelledby="upcoming-title">
    <h2 id="upcoming-title"><?= $this->t('dashboard.my_reservations') ?></h2>

    <?php if ($upcoming === []): ?>
        <p class="empty-state"><?= $this->t('dashboard.my_reservations_none') ?></p>
    <?php else: ?>
        <ul class="reservation-list">
            <?php foreach ($upcoming as $reservation): ?>
                <li>
                    <a href="<?= $this->url('/forklifts/' . $reservation->forkliftId) ?>"><?= $this->e($reservation->forkliftCode) ?></a>
                    <?= $this->period($reservation->period) ?>
                    <?php if ($reservation->isInProgressAt($now)): ?>
                        <span class="badge badge--info"><?= $this->t('reservation.in_progress') ?></span>
                    <?php endif; ?>
                    <?php if ($reservation->awaitsInspectionAt($now)): ?>
                        <?= $this->partial('partials/inspection-link', ['reservation' => $reservation, 'now' => $now]) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p><a href="/reservations"><?= $this->t('dashboard.all_reservations') ?></a></p>
</section>

<section aria-labelledby="bookable-title">
    <h2 id="bookable-title"><?= $this->t('dashboard.bookable_now') ?></h2>

    <?php if ($bookable === []): ?>
        <p class="empty-state"><?= $this->t('dashboard.bookable_none') ?></p>
    <?php else: ?>
        <ul class="card-grid">
            <?php foreach ($bookable as $forklift): ?>
                <li><?= $this->partial('partials/forklift-card', ['forklift' => $forklift]) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p><a href="/forklifts"><?= $this->t('dashboard.all_forklifts') ?></a></p>
</section>
