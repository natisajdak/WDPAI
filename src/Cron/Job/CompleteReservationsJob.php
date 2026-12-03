<?php

declare(strict_types=1);

namespace App\Cron\Job;

use App\Core\Clock;
use App\Cron\CronJobInterface;
use App\Cron\CronResult;
use App\Database\Database;

/**
 * Co 15 minut oznacza zakończone rezerwacje jako COMPLETED (trafiają do historii i raportu miesięcznego).
 * Idempotentne z natury: drugie uruchomienie nie znajdzie już aktywnych rezerwacji po czasie.
 */
final class CompleteReservationsJob implements CronJobInterface
{
    public function __construct(
        private readonly Database $database,
        private readonly Clock $clock,
    ) {
    }

    public function name(): string
    {
        return 'complete-reservations';
    }

    public function schedule(): string
    {
        return '*/15 * * * *';
    }

    public function descriptionKey(): string
    {
        return 'cron.job.complete_reservations';
    }

    public function run(): CronResult
    {
        $count = $this->database->execute(
            "UPDATE reservations SET status = 'COMPLETED' WHERE status = 'ACTIVE' AND ends_at <= :now",
            ['now' => $this->clock->now()],
        );

        return new CronResult($count, 'cron.result.reservations_completed', ['count' => $count]);
    }
}
