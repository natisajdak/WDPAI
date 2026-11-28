<?php

use App\Domain\Enum\FaultSeverity;

/**
 * @var \App\View\View $this
 * @var string $name
 * @var \App\Domain\ReadModel\FaultView $fault
 * @var string $link
 */
?>
<h1><?= $this->t('mail.fault_reported.heading', ['name' => $name]) ?></h1>
<p><?= $this->t('mail.fault_reported.intro', ['forklift' => $fault->forkliftCode, 'reporter' => $fault->reporterName ?? '–']) ?></p>
<p>
    <strong><?= $this->e($fault->title) ?></strong><br>
    <?= $this->t('fault.severity') ?>: <?= $this->t($fault->severity->labelKey()) ?>
</p>
<p><?= nl2br($this->e($fault->description)) ?></p>
<?php if ($fault->severity === FaultSeverity::Critical): ?>
    <p><strong><?= $this->t('mail.fault_reported.critical') ?></strong></p>
<?php endif; ?>
<p><a class="button" href="<?= $this->e($link) ?>"><?= $this->t('mail.fault.open') ?></a></p>
