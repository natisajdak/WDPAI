<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Cron\CronResult;
use App\Cron\CronRun;
use App\Cron\CronRunRepositoryInterface;
use App\Cron\CronRunStatus;
use DateTimeImmutable;

final class InMemoryCronRunRepository implements CronRunRepositoryInterface
{
    /** @var array<int, CronRun> */
    public array $runs = [];

    public function start(string $jobName, DateTimeImmutable $startedAt): int
    {
        $id = count($this->runs) + 1;
        $this->runs[$id] = new CronRun($id, $jobName, $startedAt, null, CronRunStatus::Running, null, null);

        return $id;
    }

    public function finish(int $runId, CronRunStatus $status, DateTimeImmutable $finishedAt, ?CronResult $result, ?string $error = null): void
    {
        $run = $this->runs[$runId];
        $this->runs[$runId] = new CronRun(
            $runId,
            $run->jobName,
            $run->startedAt,
            $finishedAt,
            $status,
            $result?->affectedRows,
            $result?->messageKey,
            $result->messageParams ?? [],
            $error,
        );
    }

    public function recent(int $limit): array
    {
        return array_slice(array_reverse(array_values($this->runs)), 0, $limit);
    }
}
