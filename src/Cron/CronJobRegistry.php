<?php

declare(strict_types=1);

namespace App\Cron;

/**
 * Lista wszystkich zadań cyklicznych: dla konsoli (bin/console.php) i panelu kierownika.
 */
final class CronJobRegistry
{
    /** @var array<string, CronJobInterface> */
    private array $jobs = [];

    public function __construct(CronJobInterface ...$jobs)
    {
        foreach ($jobs as $job) {
            $this->jobs[$job->name()] = $job;
        }
    }

    public function find(string $name): ?CronJobInterface
    {
        return $this->jobs[$name] ?? null;
    }

    /**
     * @return list<CronJobInterface>
     */
    public function all(): array
    {
        return array_values($this->jobs);
    }
}
