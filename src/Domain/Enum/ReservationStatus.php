<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum ReservationStatus: string
{
    case Active = 'ACTIVE';
    case Cancelled = 'CANCELLED';
    case Completed = 'COMPLETED';

    public function labelKey(): string
    {
        return 'reservation.status.' . strtolower($this->value);
    }
}
