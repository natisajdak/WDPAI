<?php
/**
 * Priorytet i status usterki jako znaczniki z tekstem.
 *
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\FaultView $fault
 */

use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;

$severityModifier = match ($fault->severity) {
    FaultSeverity::Critical => 'danger',
    FaultSeverity::Medium => 'warning',
    FaultSeverity::Low => 'neutral',
};

$statusModifier = match ($fault->status) {
    FaultStatus::Open => 'warning',
    FaultStatus::InProgress => 'info',
    FaultStatus::Resolved => 'success',
    FaultStatus::Rejected => 'neutral',
};
?>
<ul class="badge-list">
    <li class="badge badge--<?= $severityModifier ?>"><?= $this->t($fault->severity->labelKey()) ?></li>
    <li class="badge badge--<?= $statusModifier ?>" data-fault-status-badge><?= $this->t($fault->status->labelKey()) ?></li>
</ul>
