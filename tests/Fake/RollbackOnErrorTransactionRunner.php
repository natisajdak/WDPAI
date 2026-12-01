<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Database\TransactionRunner;
use Throwable;

/**
 * Atrapa transakcji, która przy wyjątku przywraca stan rezerwacji przypomnień, tak jak ROLLBACK w bazie.
 */
final class RollbackOnErrorTransactionRunner implements TransactionRunner
{
    public function __construct(private readonly InMemoryUdtReminderRepository $reminders)
    {
    }

    public function transactional(callable $operation): mixed
    {
        $snapshot = $this->reminders->claimed;

        try {
            return $operation();
        } catch (Throwable $e) {
            $this->reminders->claimed = $snapshot;

            throw $e;
        }
    }
}
