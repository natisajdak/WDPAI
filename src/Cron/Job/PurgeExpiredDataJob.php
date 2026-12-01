<?php

declare(strict_types=1);

namespace App\Cron\Job;

use App\Core\Clock;
use App\Cron\CronJobInterface;
use App\Cron\CronResult;
use App\Database\Database;

/**
 * Codzienne sprzątanie danych, które nie są już potrzebne: wygasłe lub użyte tokeny resetu hasła
 * i stare próby logowania (limit prób sprawdza tylko ostatnie 15 minut).
 */
final class PurgeExpiredDataJob implements CronJobInterface
{
    /** Tokeny trzymamy jeszcze dobę po wygaśnięciu, żeby link sprzed chwili dawał czytelny komunikat. */
    private const TOKEN_GRACE = '1 day';

    private const LOGIN_ATTEMPTS_RETENTION = '30 days';

    public function __construct(
        private readonly Database $database,
        private readonly Clock $clock,
    ) {
    }

    public function name(): string
    {
        return 'purge-expired';
    }

    public function schedule(): string
    {
        return '0 3 * * *';
    }

    public function descriptionKey(): string
    {
        return 'cron.job.purge_expired';
    }

    public function run(): CronResult
    {
        $now = $this->clock->now();
        $tokenCutoff = $now->modify('-' . self::TOKEN_GRACE);

        $tokens = $this->database->execute(
            'DELETE FROM password_reset_tokens WHERE expires_at < :cutoff OR used_at < :cutoff',
            ['cutoff' => $tokenCutoff],
        );

        $attempts = $this->database->execute(
            'DELETE FROM login_attempts WHERE attempted_at < :cutoff',
            ['cutoff' => $now->modify('-' . self::LOGIN_ATTEMPTS_RETENTION)],
        );

        return new CronResult($tokens + $attempts, sprintf('Usunięte tokeny: %d, stare próby logowania: %d.', $tokens, $attempts));
    }
}
