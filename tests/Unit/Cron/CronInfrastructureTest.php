<?php

declare(strict_types=1);

namespace Tests\Unit\Cron;

use App\Console\ConsoleApplication;
use App\Cron\CronJobInterface;
use App\Cron\CronJobRegistry;
use App\Cron\CronResult;
use App\Cron\CronRunner;
use App\Cron\CronRunStatus;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fake\FrozenClock;
use Tests\Fake\InMemoryCronRunRepository;

/**
 * CronRunner, rejestr zadań, konsola i zgodność docker/cron/crontab z harmonogramami w kodzie.
 */
final class CronInfrastructureTest extends TestCase
{
    private InMemoryCronRunRepository $runs;

    private CronRunner $runner;

    protected function setUp(): void
    {
        $this->runs = new InMemoryCronRunRepository();
        $this->runner = new CronRunner($this->runs, new FrozenClock());
    }

    public function testSuccessfulRunIsLogged(): void
    {
        $run = $this->runner->run($this->job('ok', static fn (): CronResult => new CronResult(3, 'cron.result.reservations_completed', ['count' => 3])));

        self::assertSame(CronRunStatus::Success, $run->status);
        self::assertSame(3, $this->runs->runs[1]->affectedRows);
        self::assertSame('cron.result.reservations_completed', $this->runs->runs[1]->messageKey);
        self::assertSame(['count' => 3], $this->runs->runs[1]->messageParams);
        self::assertNull($this->runs->runs[1]->error);
    }

    public function testSummaryIsTranslatedForTheViewer(): void
    {
        $run = $this->runner->run($this->job('ok', static fn (): CronResult => new CronResult(2, 'cron.result.udt_sent', ['codes' => 'WD-01, WD-03'])));
        $translator = new Translator(dirname(__DIR__, 3) . '/lang', 'pl', ['pl', 'en']);

        self::assertSame('Wysłano przypomnienia UDT: WD-01, WD-03.', $run->summary($translator));

        $translator->setLocale('en');
        self::assertSame('UDT reminders sent: WD-01, WD-03.', $run->summary($translator));
    }

    public function testFailureIsLoggedInsteadOfCrashing(): void
    {
        $this->expectErrorLog();

        $run = $this->runner->run($this->job('broken', static fn (): CronResult => throw new RuntimeException('Baza niedostępna')));

        self::assertSame(CronRunStatus::Failed, $run->status);
        self::assertSame('Baza niedostępna', $this->runs->runs[1]->error);
        self::assertNull($this->runs->runs[1]->messageKey);
        self::assertNotNull($this->runs->runs[1]->finishedAt);
    }

    public function testConsoleReturnsExitCodes(): void
    {
        $console = new ConsoleApplication(
            new CronJobRegistry($this->job('ok', static fn (): CronResult => new CronResult(0, 'cron.result.udt_none_due'))),
            $this->runner,
            new Translator(dirname(__DIR__, 3) . '/lang', 'pl', ['pl', 'en']),
        );
        $output = fopen('php://memory', 'w+');

        self::assertSame(0, $console->run(['console.php', 'cron:ok'], $output));
        self::assertSame(1, $console->run(['console.php', 'cron:nie-ma'], $output));
        self::assertSame(1, $console->run(['console.php', 'ok'], $output), 'Bez prefiksu cron: polecenie jest nieznane.');

        rewind($output);
        self::assertStringContainsString('cron:ok SUCCESS', (string) stream_get_contents($output));
    }

    public function testCrontabMatchesJobSchedules(): void
    {
        $crontab = (string) file_get_contents(dirname(__DIR__, 3) . '/docker/cron/crontab');
        $expected = [
            'complete-reservations' => '*/15 * * * *',
            'udt-reminders' => '0 6 * * *',
            'purge-expired' => '0 3 * * *',
        ];

        preg_match_all('/^(\S+ \S+ \S+ \S+ \S+)\s+php \/var\/www\/html\/bin\/console\.php cron:([a-z-]+)$/m', $crontab, $matches, PREG_SET_ORDER);
        $scheduled = [];

        foreach ($matches as $match) {
            $scheduled[$match[2]] = $match[1];
        }

        self::assertSame($expected, $scheduled);
    }

    /**
     * @param callable(): CronResult $body
     */
    private function job(string $name, callable $body): CronJobInterface
    {
        return new class ($name, $body) implements CronJobInterface {
            /** @var callable(): CronResult */
            private $body;

            public function __construct(private readonly string $jobName, callable $body)
            {
                $this->body = $body;
            }

            public function name(): string
            {
                return $this->jobName;
            }

            public function schedule(): string
            {
                return '* * * * *';
            }

            public function descriptionKey(): string
            {
                return 'cron.job.test';
            }

            public function run(): CronResult
            {
                return ($this->body)();
            }
        };
    }
}
