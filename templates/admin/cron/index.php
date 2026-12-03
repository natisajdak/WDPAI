<?php
/**
 * @var \App\View\View $this
 * @var list<\App\Cron\CronJobInterface> $jobs
 * @var list<\App\Cron\CronRun> $runs
 */

use App\Cron\CronRunStatus;
?>
<section aria-labelledby="cron-title">
    <h1 id="cron-title"><?= $this->t('cron.title') ?></h1>
    <p><?= $this->t('cron.intro') ?></p>

    <div class="table-wrap" tabindex="0">
    <table class="data-table">
        <caption><?= $this->t('cron.jobs_caption') ?></caption>
        <thead>
            <tr>
                <th scope="col"><?= $this->t('cron.col.job') ?></th>
                <th scope="col"><?= $this->t('cron.col.description') ?></th>
                <th scope="col"><?= $this->t('cron.col.schedule') ?></th>
                <th scope="col"><?= $this->t('reservations.col.actions') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($jobs as $job): ?>
                <tr>
                    <th scope="row"><code>cron:<?= $this->e($job->name()) ?></code></th>
                    <td><?= $this->t($job->descriptionKey()) ?></td>
                    <td><code><?= $this->e($job->schedule()) ?></code></td>
                    <td>
                        <form method="post" action="<?= $this->url('/admin/cron-runs/' . $job->name() . '/run') ?>">
                            <?= $this->csrfField() ?>
                            <button type="submit" class="button button--ghost"
                                    aria-label="<?= $this->t('cron.run_label', ['job' => $job->name()]) ?>"><?= $this->t('cron.run') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <h2><?= $this->t('cron.history') ?></h2>

    <?php if ($runs === []): ?>
        <p class="empty-state"><?= $this->t('cron.history_empty') ?></p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0">
        <table class="data-table">
            <caption class="visually-hidden"><?= $this->t('cron.history') ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= $this->t('cron.col.started') ?></th>
                    <th scope="col"><?= $this->t('cron.col.job') ?></th>
                    <th scope="col"><?= $this->t('cron.col.status') ?></th>
                    <th scope="col" class="numeric"><?= $this->t('cron.col.affected') ?></th>
                    <th scope="col" class="numeric"><?= $this->t('cron.col.duration') ?></th>
                    <th scope="col"><?= $this->t('cron.col.message') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($runs as $run):
                    $modifier = match ($run->status) {
                        CronRunStatus::Success => 'success',
                        CronRunStatus::Failed => 'danger',
                        CronRunStatus::Running => 'info',
                    };
                    ?>
                    <tr>
                        <td><?= $this->dateTime($run->startedAt) ?></td>
                        <th scope="row"><code><?= $this->e($run->jobName) ?></code></th>
                        <td><span class="badge badge--<?= $modifier ?>"><?= $this->t($run->status->labelKey()) ?></span></td>
                        <td class="numeric"><?= $this->e($run->affectedRows ?? '–') ?></td>
                        <td class="numeric"><?= $run->durationMilliseconds() === null ? '–' : $this->number($run->durationMilliseconds()) . ' ms' ?></td>
                        <td><?= $run->messageKey === null ? $this->e($run->error ?? '') : $this->t($run->messageKey, $run->messageParams) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
