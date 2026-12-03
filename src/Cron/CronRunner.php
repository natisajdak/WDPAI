<?php

declare(strict_types=1);

namespace App\Cron;

use App\Core\Clock;
use Throwable;

/**
 * Uruchamia zadanie i zapisuje przebieg w cron_runs: start (RUNNING), potem SUCCESS albo FAILED z komunikatem.
 * Wyjątek z zadania nie przerywa działania kontenera cron: trafia do logu i do tabeli.
 */
final class CronRunner
{
    public function __construct(
        private readonly CronRunRepositoryInterface $runs,
        private readonly Clock $clock,
    ) {
    }

    public function run(CronJobInterface $job): CronRun
    {
        $startedAt = $this->clock->now();
        $runId = $this->runs->start($job->name(), $startedAt);

        $result = null;
        $error = null;

        try {
            $result = $job->run();
            $status = CronRunStatus::Success;
        } catch (Throwable $e) {
            error_log(sprintf('[cron:%s] %s', $job->name(), $e));
            $status = CronRunStatus::Failed;
            $error = $e->getMessage();
        }

        $finishedAt = $this->clock->now();
        $this->runs->finish($runId, $status, $finishedAt, $result, $error);

        return new CronRun(
            $runId,
            $job->name(),
            $startedAt,
            $finishedAt,
            $status,
            $result?->affectedRows,
            $result?->messageKey,
            $result->messageParams ?? [],
            $error,
        );
    }
}
