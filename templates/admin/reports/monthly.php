<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\MonthlyReport $report
 */

$monthLabel = $this->translate('month.' . $report->month->format('n')) . ' ' . $report->month->format('Y');
?>
<section aria-labelledby="report-title">
    <h1 id="report-title"><?= $this->t('report.heading', ['month' => $monthLabel]) ?></h1>

    <nav class="pagination" aria-label="<?= $this->t('report.months_label') ?>">
        <a class="pagination__link" rel="prev" href="<?= $this->url('/admin/reports/' . $report->previousMonth()->format('Y/m')) ?>"><?= $this->t('report.previous') ?></a>
        <span class="pagination__status" aria-current="page"><?= $this->e($monthLabel) ?></span>
        <a class="pagination__link" rel="next" href="<?= $this->url('/admin/reports/' . $report->nextMonth()->format('Y/m')) ?>"><?= $this->t('report.next') ?></a>
    </nav>

    <p><?= $this->t('report.intro') ?></p>

    <div class="table-wrap" tabindex="0">
    <table class="data-table">
        <caption><?= $this->t('report.caption', ['month' => $monthLabel]) ?></caption>
        <thead>
            <tr>
                <th scope="col"><?= $this->t('forklift.code') ?></th>
                <th scope="col"><?= $this->t('forklift.model') ?></th>
                <th scope="col" class="numeric"><?= $this->t('report.reservations') ?></th>
                <th scope="col" class="numeric"><?= $this->t('report.hours') ?></th>
                <th scope="col" class="numeric"><?= $this->t('report.faults') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($report->rows as $row): ?>
                <tr>
                    <th scope="row"><a href="<?= $this->url('/forklifts/' . $row->forkliftId) ?>"><?= $this->e($row->internalCode) ?></a></th>
                    <td><?= $this->e($row->model) ?></td>
                    <td class="numeric"><?= $this->number($row->reservationsCount) ?></td>
                    <td class="numeric"><?= $this->number($row->hoursUsed, 1) ?></td>
                    <td class="numeric"><?= $this->number($row->faultsCount) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th scope="row" colspan="2"><?= $this->t('report.total') ?></th>
                <td class="numeric"><?= $this->number($report->totalReservations()) ?></td>
                <td class="numeric"><?= $this->number($report->totalHours(), 1) ?></td>
                <td class="numeric"><?= $this->number($report->totalFaults()) ?></td>
            </tr>
        </tfoot>
    </table>
    </div>
</section>
