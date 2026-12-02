<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\Query\FaultFilter $filter
 * @var list<\App\Domain\ReadModel\FaultView> $faults
 * @var list<\App\Domain\Enum\FaultStatus> $statuses
 * @var list<\App\Domain\Enum\FaultSeverity> $severities
 * @var bool $showReporter
 */

$statusOptions = [];
foreach ($statuses as $status) {
    $statusOptions[$status->value] = $this->translate($status->labelKey());
}

$severityOptions = [];
foreach ($severities as $severity) {
    $severityOptions[$severity->value] = $this->translate($severity->labelKey());
}
?>
<section aria-labelledby="faults-title">
    <h1 id="faults-title"><?= $this->t($showReporter ? 'faults.title' : 'faults.title_mine') ?></h1>

    <form class="filters" method="get" action="/faults" aria-label="<?= $this->t('filters.label_faults') ?>">
        <?= $this->partial('components/form/select', [
            'name' => 'status',
            'labelKey' => 'filters.status',
            'emptyKey' => 'filters.any',
            'options' => $statusOptions,
            'selected' => $filter->status?->value,
        ]) ?>

        <?= $this->partial('components/form/select', [
            'name' => 'severity',
            'labelKey' => 'fault.severity',
            'emptyKey' => 'filters.any',
            'options' => $severityOptions,
            'selected' => $filter->severity?->value,
        ]) ?>

        <?php if ($filter->forkliftId !== null): ?>
            <input type="hidden" name="forklift" value="<?= $this->e($filter->forkliftId) ?>">
        <?php endif; ?>

        <div class="filters__actions">
            <button type="submit" class="button button--primary"><?= $this->t('filters.apply') ?></button>
            <?php if ($filter->isFiltered()): ?>
                <a class="button button--ghost" href="/faults"><?= $this->t('filters.clear') ?></a>
            <?php endif; ?>
        </div>
    </form>

    <p class="results-summary" role="status"><?= $this->t('faults.results', ['count' => count($faults)]) ?></p>

    <?php if ($faults === []): ?>
        <p class="empty-state"><?= $this->t('faults.empty') ?></p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0">
        <table class="data-table">
            <caption class="visually-hidden"><?= $this->t('faults.title') ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= $this->t('fault.title') ?></th>
                    <th scope="col"><?= $this->t('forklift.code') ?></th>
                    <th scope="col"><?= $this->t('fault.state') ?></th>
                    <?php if ($showReporter): ?>
                        <th scope="col"><?= $this->t('fault.reporter') ?></th>
                    <?php endif; ?>
                    <th scope="col"><?= $this->t('fault.created_at') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($faults as $fault): ?>
                    <tr>
                        <th scope="row"><a href="<?= $this->url('/faults/' . $fault->id) ?>"><?= $this->e($fault->title) ?></a></th>
                        <td><a href="<?= $this->url('/forklifts/' . $fault->forkliftId) ?>"><?= $this->e($fault->forkliftCode) ?></a></td>
                        <td><?= $this->partial('partials/fault-badges', ['fault' => $fault]) ?></td>
                        <?php if ($showReporter): ?>
                            <td><?= $this->e($fault->reporterName ?? '–') ?></td>
                        <?php endif; ?>
                        <td><?= $this->dateTime($fault->createdAt) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
