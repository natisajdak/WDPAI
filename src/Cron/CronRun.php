<?php

declare(strict_types=1);

namespace App\Cron;

use DateTimeImmutable;

/**
 * Jedno uruchomienie zadania zapisane w tabeli cron_runs.
 */
final class CronRun
{
    public function __construct(
        public readonly int $id,
        public readonly string $jobName,
        public readonly DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $finishedAt,
        public readonly CronRunStatus $status,
        public readonly ?int $affectedRows,
        public readonly ?string $message,
    ) {
    }

    public function durationMilliseconds(): ?int
    {
        if ($this->finishedAt === null) {
            return null;
        }

        return (int) round(((float) $this->finishedAt->format('U.u') - (float) $this->startedAt->format('U.u')) * 1000);
    }
}
