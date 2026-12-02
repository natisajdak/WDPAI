<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\Query\ReservationScope $scope
 * @var list<\App\Domain\Query\ReservationScope> $scopes
 * @var list<\App\Domain\ReadModel\ReservationView> $reservations
 * @var bool $showOperator
 * @var \DateTimeImmutable $now
 */
?>
<section aria-labelledby="reservations-title">
    <h1 id="reservations-title"><?= $this->t($showOperator ? 'reservations.title_all' : 'reservations.title') ?></h1>

    <nav class="tabs" aria-label="<?= $this->t('reservations.scope_label') ?>">
        <ul>
            <?php foreach ($scopes as $item): ?>
                <li>
                    <a href="<?= $this->url('/reservations', ['scope' => $item->value]) ?>"
                       <?= $item === $scope ? 'aria-current="page"' : '' ?>><?= $this->t($item->labelKey()) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <?php if ($reservations === []): ?>
        <p class="empty-state"><?= $this->t('reservations.empty') ?></p>
        <p><a href="/forklifts"><?= $this->t('dashboard.all_forklifts') ?></a></p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0">
        <table class="data-table">
            <caption class="visually-hidden"><?= $this->t($scope->labelKey()) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= $this->t('forklift.code') ?></th>
                    <th scope="col"><?= $this->t('reservations.col.period') ?></th>
                    <?php if ($showOperator): ?>
                        <th scope="col"><?= $this->t('reservations.col.operator') ?></th>
                    <?php endif; ?>
                    <th scope="col"><?= $this->t('reservations.col.status') ?></th>
                    <th scope="col"><?= $this->t('reservations.col.inspection') ?></th>
                    <th scope="col"><?= $this->t('reservations.col.actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <th scope="row">
                            <a href="<?= $this->url('/forklifts/' . $reservation->forkliftId) ?>"><?= $this->e($reservation->forkliftCode) ?></a>
                            <span class="muted"><?= $this->e($reservation->forkliftModel) ?></span>
                        </th>
                        <td><?= $this->period($reservation->period) ?></td>
                        <?php if ($showOperator): ?>
                            <td><?= $this->e($reservation->userName) ?></td>
                        <?php endif; ?>
                        <td>
                            <?= $this->t($reservation->isInProgressAt($now) ? 'reservation.in_progress' : $reservation->status->labelKey()) ?>
                        </td>
                        <td><?= $this->partial('partials/inspection-link', ['reservation' => $reservation, 'now' => $now]) ?></td>
                        <td>
                            <?php if ($reservation->isCancellableAt($now)): ?>
                                <form method="post" action="<?= $this->url('/reservations/' . $reservation->id . '/cancel') ?>">
                                    <?= $this->csrfField() ?>
                                    <button type="submit" class="button button--ghost"
                                            aria-label="<?= $this->t('reservation.cancel_label', ['forklift' => $reservation->forkliftCode]) ?>">
                                        <?= $this->t('reservation.cancel') ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                –
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
