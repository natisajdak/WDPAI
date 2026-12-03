<?php

declare(strict_types=1);

namespace App\Console;

use App\Cron\CronJobRegistry;
use App\Cron\CronRunner;
use App\Cron\CronRunStatus;
use App\I18n\Translator;

/**
 * Polecenia CLI: `php bin/console.php cron:{nazwa}` uruchamia zadanie, bez argumentów wypisuje listę.
 * Kod wyjścia 0 = sukces, 1 = błąd zadania albo nieznane polecenie (supercronic zapisze to w logu).
 */
final class ConsoleApplication
{
    private const PREFIX = 'cron:';

    public function __construct(
        private readonly CronJobRegistry $jobs,
        private readonly CronRunner $runner,
        private readonly Translator $translator,
    ) {
    }

    /**
     * @param list<string> $argv
     * @param resource $output
     */
    public function run(array $argv, $output = STDOUT): int
    {
        $command = $argv[1] ?? null;

        if ($command === null || $command === 'list') {
            $this->printList($output);

            return 0;
        }

        $job = str_starts_with($command, self::PREFIX) ? $this->jobs->find(substr($command, strlen(self::PREFIX))) : null;

        if ($job === null) {
            fwrite($output, sprintf("Nieznane polecenie: %s\n\n", $command));
            $this->printList($output);

            return 1;
        }

        $run = $this->runner->run($job);

        fwrite($output, sprintf(
            "[%s] %s%s %s (%s, %d ms): %s\n",
            $run->startedAt->format('Y-m-d H:i:s'),
            self::PREFIX,
            $job->name(),
            $run->status->value,
            $run->affectedRows ?? '-',
            $run->durationMilliseconds() ?? 0,
            $run->summary($this->translator),
        ));

        return $run->status === CronRunStatus::Success ? 0 : 1;
    }

    /**
     * @param resource $output
     */
    private function printList($output): void
    {
        fwrite($output, "Dostępne polecenia:\n");

        foreach ($this->jobs->all() as $job) {
            fwrite($output, sprintf("  %s%-24s %s\n", self::PREFIX, $job->name(), $job->schedule()));
        }
    }
}
