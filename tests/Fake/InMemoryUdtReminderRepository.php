<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\ReadModel\UdtExpiry;
use App\Repository\Contract\UdtReminderRepositoryInterface;
use DateTimeImmutable;

/**
 * Badania i wysłane przypomnienia w pamięci. claim() działa jak UNIQUE + ON CONFLICT DO NOTHING.
 */
final class InMemoryUdtReminderRepository implements UdtReminderRepositoryInterface
{
    /** @var list<array{id: int, code: string, validUntil: string}> */
    public array $inspections = [];

    /** @var array<string, true> klucz: "{inspectionId}:{days}" */
    public array $claimed = [];

    public function addInspection(int $id, string $code, string $validUntil): void
    {
        $this->inspections[] = ['id' => $id, 'code' => $code, 'validUntil' => $validUntil];
    }

    public function findExpiring(DateTimeImmutable $today, int $withinDays): array
    {
        $result = [];

        foreach ($this->inspections as $inspection) {
            $validUntil = new DateTimeImmutable($inspection['validUntil']);

            if ($validUntil < $today || $validUntil > $today->modify(sprintf('+%d days', $withinDays))) {
                continue;
            }

            $sent = [];

            foreach (array_keys($this->claimed) as $key) {
                [$id, $days] = array_map('intval', explode(':', $key));

                if ($id === $inspection['id']) {
                    $sent[] = $days;
                }
            }

            $result[] = new UdtExpiry($inspection['id'], $inspection['id'], $inspection['code'], 'Linde E20', $validUntil, $sent);
        }

        return $result;
    }

    public function claim(int $inspectionId, int $daysBefore): bool
    {
        $key = $inspectionId . ':' . $daysBefore;

        if (isset($this->claimed[$key])) {
            return false;
        }

        $this->claimed[$key] = true;

        return true;
    }
}
