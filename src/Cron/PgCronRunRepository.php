<?php

declare(strict_types=1);

namespace App\Cron;

use App\Database\Database;
use DateTimeImmutable;

final class PgCronRunRepository implements CronRunRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function start(string $jobName, DateTimeImmutable $startedAt): int
    {
        return (int) $this->database->fetchValue(
            'INSERT INTO cron_runs (job_name, started_at) VALUES (:job_name, :started_at) RETURNING id',
            ['job_name' => $jobName, 'started_at' => $startedAt],
        );
    }

    public function finish(int $runId, CronRunStatus $status, DateTimeImmutable $finishedAt, ?CronResult $result, ?string $error = null): void
    {
        $this->database->execute(
            'UPDATE cron_runs
                SET status = :status, finished_at = :finished_at, affected_rows = :affected,
                    message_key = :message_key, message_params = CAST(:message_params AS jsonb), error = :error
              WHERE id = :id',
            [
                'status' => $status,
                'finished_at' => $finishedAt,
                'affected' => $result?->affectedRows,
                'message_key' => $result?->messageKey,
                'message_params' => json_encode((object) ($result->messageParams ?? []), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'error' => $error,
                'id' => $runId,
            ],
        );
    }

    public function recent(int $limit): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, job_name, started_at, finished_at, status, affected_rows, message_key, message_params, error
               FROM cron_runs ORDER BY started_at DESC, id DESC LIMIT :limit',
            ['limit' => $limit],
        );

        return array_map(
            static fn (array $row): CronRun => new CronRun(
                id: (int) $row['id'],
                jobName: (string) $row['job_name'],
                startedAt: new DateTimeImmutable((string) $row['started_at']),
                finishedAt: $row['finished_at'] === null ? null : new DateTimeImmutable((string) $row['finished_at']),
                status: CronRunStatus::from((string) $row['status']),
                affectedRows: $row['affected_rows'] === null ? null : (int) $row['affected_rows'],
                messageKey: $row['message_key'] === null ? null : (string) $row['message_key'],
                messageParams: json_decode((string) $row['message_params'], true, flags: JSON_THROW_ON_ERROR),
                error: $row['error'] === null ? null : (string) $row['error'],
            ),
            $rows,
        );
    }
}
