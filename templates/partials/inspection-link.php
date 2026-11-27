<?php
/**
 * Stan kontroli przed jazdą dla rezerwacji: link do wyniku, przycisk „Wykonaj kontrolę” albo „Brak”.
 *
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\ReservationView $reservation
 * @var \DateTimeImmutable $now
 */

$url = $this->url('/reservations/' . $reservation->id . '/inspection');
$isOwner = $this->currentUser()?->id === $reservation->userId;
?>
<?php if ($reservation->hasInspection): ?>
    <a href="<?= $url ?>"><?= $this->t('reservation.inspection_view') ?></a>
<?php elseif ($isOwner && $reservation->awaitsInspectionAt($now)): ?>
    <a class="button button--primary" href="<?= $url ?>"><?= $this->t('reservation.inspection_start') ?></a>
<?php else: ?>
    <?= $this->t('reservation.inspection_missing') ?>
<?php endif; ?>
