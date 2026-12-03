<?php

declare(strict_types=1);

namespace App\Cron;

use DateTimeImmutable;

interface CronRunRepositoryInterface
{
    public function start(string $jobName, DateTimeImmutable $startedAt): int;

    public function finish(int $runId, CronRunStatus $status, DateTimeImmutable $finishedAt, ?CronResult $result, ?string $error = null): void;

    /**
     * @return list<CronRun> od najnowszego
     */
    public function recent(int $limit): array;
}
