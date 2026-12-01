<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\ReadModel\UdtExpiry;
use DateTimeImmutable;

interface UdtReminderRepositoryInterface
{
    /**
     * Najnowsze badania wózków w eksploatacji, ważne od dziś do dziś + $withinDays.
     *
     * @return list<UdtExpiry>
     */
    public function findExpiring(DateTimeImmutable $today, int $withinDays): array;

    /**
     * Rezerwuje wysyłkę przypomnienia. Zwraca false, gdy dla tej pary już istnieje wpis
     * (UNIQUE(technical_inspection_id, days_before)), więc drugi proces nie wyśle duplikatu.
     */
    public function claim(int $inspectionId, int $daysBefore): bool;
}
