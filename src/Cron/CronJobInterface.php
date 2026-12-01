<?php

declare(strict_types=1);

namespace App\Cron;

/**
 * Zadanie cykliczne uruchamiane przez supercronic (docker/cron/crontab) albo ręcznie z panelu kierownika.
 * Każde zadanie musi być bezpieczne przy ponownym uruchomieniu (idempotentne).
 */
interface CronJobInterface
{
    /**
     * Nazwa używana w poleceniu (cron:{name}), w adresie panelu i w logu cron_runs.
     */
    public function name(): string;

    /**
     * Harmonogram w składni crona. Test CrontabTest pilnuje, żeby był taki sam jak w docker/cron/crontab.
     */
    public function schedule(): string;

    public function descriptionKey(): string;

    public function run(): CronResult;
}
