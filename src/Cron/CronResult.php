<?php

declare(strict_types=1);

namespace App\Cron;

final class CronResult
{
    public function __construct(
        public readonly int $affectedRows,
        public readonly string $message,
    ) {
    }
}
