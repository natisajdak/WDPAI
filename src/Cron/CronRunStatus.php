<?php

declare(strict_types=1);

namespace App\Cron;

enum CronRunStatus: string
{
    case Running = 'RUNNING';
    case Success = 'SUCCESS';
    case Failed = 'FAILED';

    public function labelKey(): string
    {
        return 'cron.status.' . strtolower($this->value);
    }
}
