<?php
/**
 * @var \App\View\View $this
 * @var string $name
 * @var \App\Domain\ReadModel\FaultView $fault
 * @var string $link
 */
?>
<h1><?= $this->t('mail.fault_status.heading', ['name' => $name]) ?></h1>
<p><?= $this->t('mail.fault_status.intro', [
    'title' => $fault->title,
    'forklift' => $fault->forkliftCode,
    'status' => $this->translate($fault->status->labelKey()),
]) ?></p>
<?php if ($fault->resolutionNote !== null): ?>
    <p><?= $this->t('fault.resolution_note') ?>: <?= $this->e($fault->resolutionNote) ?></p>
<?php endif; ?>
<p><a class="button" href="<?= $this->e($link) ?>"><?= $this->t('mail.fault.open') ?></a></p>
