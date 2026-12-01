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

        try {
            $result = $job->run();
            $status = CronRunStatus::Success;
            $affected = $result->affectedRows;
            $message = $result->message;
        } catch (Throwable $e) {
            error_log(sprintf('[cron:%s] %s', $job->name(), $e));
            $status = CronRunStatus::Failed;
            $affected = null;
            $message = $e->getMessage();
        }

        $finishedAt = $this->clock->now();
        $this->runs->finish($runId, $status, $finishedAt, $affected, $message);

        return new CronRun($runId, $job->name(), $startedAt, $finishedAt, $status, $affected, $message);
    }
}
