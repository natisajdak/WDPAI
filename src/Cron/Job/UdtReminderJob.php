<?php

declare(strict_types=1);

namespace App\Cron\Job;

use App\Core\Clock;
use App\Cron\CronJobInterface;
use App\Cron\CronResult;
use App\Database\TransactionRunner;
use App\Domain\Enum\Role;
use App\Domain\ReadModel\UdtExpiry;
use App\Mail\MailComposer;
use App\Mail\MailerInterface;
use App\Repository\Contract\UdtReminderRepositoryInterface;
use App\Repository\Contract\UserRepositoryInterface;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Codzienne przypomnienie kierownikom o badaniach UDT, które wkrótce wygasną (progi z UDT_REMINDER_DAYS, np. 30 i 7 dni).
 *
 * Idempotencja: każda para (badanie, próg) jest najpierw rezerwowana w udt_reminders (UNIQUE + ON CONFLICT DO NOTHING),
 * dopiero potem idzie e-mail. Ponowne uruchomienie tego samego dnia nic nie wyśle. Jeśli wysyłka się nie uda,
 * transakcja jest wycofywana, więc następne uruchomienie spróbuje jeszcze raz.
 */
final class UdtReminderJob implements CronJobInterface
{
    /** @var list<int> rosnąco, np. [7, 30] */
    private readonly array $thresholds;

    /**
     * @param list<int> $thresholds
     */
    public function __construct(
        private readonly UdtReminderRepositoryInterface $reminders,
        private readonly UserRepositoryInterface $users,
        private readonly MailerInterface $mailer,
        private readonly MailComposer $composer,
        private readonly TransactionRunner $transactions,
        private readonly Clock $clock,
        array $thresholds,
        private readonly string $appUrl,
    ) {
        $thresholds = array_values(array_unique(array_filter($thresholds, static fn (int $days): bool => $days > 0)));

        if ($thresholds === []) {
            throw new InvalidArgumentException('UDT_REMINDER_DAYS musi zawierać co najmniej jedną dodatnią liczbę dni.');
        }

        sort($thresholds);
        $this->thresholds = $thresholds;
    }

    public function name(): string
    {
        return 'udt-reminders';
    }

    public function schedule(): string
    {
        return '0 6 * * *';
    }

    public function descriptionKey(): string
    {
        return 'cron.job.udt_reminders';
    }

    public function run(): CronResult
    {
        $today = $this->clock->now()->setTime(0, 0);
        $due = $this->dueReminders($today);

        if ($due === []) {
            return new CronResult(0, 'cron.result.udt_none_due');
        }

        $sent = $this->transactions->transactional(function () use ($due): array {
            // Rezerwujemy przed wysyłką: wpis, którego nie udało się dodać, wysłał już ktoś inny.
            $claimed = array_values(array_filter($due, fn (array $item): bool => $this->reminders->claim($item['expiry']->inspectionId, $item['threshold'])));

            if ($claimed !== []) {
                $this->notifyManagers($claimed);
            }

            return $claimed;
        });

        $codes = implode(', ', array_map(static fn (array $item): string => $item['expiry']->forkliftCode, $sent));

        return $sent === []
            ? new CronResult(0, 'cron.result.udt_already_sent')
            : new CronResult(count($sent), 'cron.result.udt_sent', ['codes' => $codes]);
    }

    /**
     * Dla każdego badania wybieramy najmniejszy próg, w który już wpadło. Jeśli przypomnienie z tym
     * lub bliższym progiem już poszło, pomijamy, więc badanie z 5 dniami do końca nie dostanie dwóch maili (30 i 7) naraz.
     *
     * @return list<array{expiry: UdtExpiry, threshold: int, daysLeft: int}>
     */
    private function dueReminders(DateTimeImmutable $today): array
    {
        $due = [];

        foreach ($this->reminders->findExpiring($today, max($this->thresholds)) as $expiry) {
            $daysLeft = $expiry->daysLeft($today);
            $threshold = array_find($this->thresholds, static fn (int $days): bool => $daysLeft <= $days);

            if ($threshold === null || array_any($expiry->sentThresholds, static fn (int $sent): bool => $sent <= $threshold)) {
                continue;
            }

            $due[] = ['expiry' => $expiry, 'threshold' => $threshold, 'daysLeft' => $daysLeft];
        }

        return $due;
    }

    /**
     * @param list<array{expiry: UdtExpiry, threshold: int, daysLeft: int}> $items
     */
    private function notifyManagers(array $items): void
    {
        foreach ($this->users->findActiveByRole(Role::Admin) as $manager) {
            $this->mailer->send($this->composer->compose(
                $manager->email,
                $manager->fullName(),
                $manager->locale,
                'mail.udt_reminder.subject',
                'emails/udt-reminder',
                [
                    'name' => $manager->firstName,
                    'items' => $items,
                    'link' => rtrim($this->appUrl, '/') . '/dashboard',
                ],
            ));
        }
    }
}
