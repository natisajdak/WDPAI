<?php

declare(strict_types=1);

namespace App\Cron;

use App\I18n\Translator;
use DateTimeImmutable;

/**
 * Jedno uruchomienie zadania zapisane w tabeli cron_runs.
 */
final class CronRun
{
    /**
     * @param array<string, string|int> $messageParams
     */
    public function __construct(
        public readonly int $id,
        public readonly string $jobName,
        public readonly DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $finishedAt,
        public readonly CronRunStatus $status,
        public readonly ?int $affectedRows,
        public readonly ?string $messageKey = null,
        public readonly array $messageParams = [],
        public readonly ?string $error = null,
    ) {
    }

    public function durationMilliseconds(): ?int
    {
        if ($this->finishedAt === null) {
            return null;
        }

        return (int) round(((float) $this->finishedAt->format('U.u') - (float) $this->startedAt->format('U.u')) * 1000);
    }

    /**
     * Opis wyniku w bieżącym języku. Przy błędzie zwraca komunikat wyjątku (techniczny, nie tłumaczony).
     */
    public function summary(Translator $translator): string
    {
        if ($this->messageKey !== null) {
            return $translator->trans($this->messageKey, $this->messageParams);
        }

        return $this->error ?? '';
    }
}
