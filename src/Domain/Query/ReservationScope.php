<?php

declare(strict_types=1);

namespace App\Domain\Query;

/**
 * Zakładki listy rezerwacji (/reservations?scope=...).
 */
enum ReservationScope: string
{
    /** Aktywne, które się jeszcze nie skończyły (także trwające). */
    case Upcoming = 'upcoming';
    /** Zakończone. */
    case History = 'history';
    case Cancelled = 'cancelled';

    public function labelKey(): string
    {
        return 'reservations.scope.' . $this->value;
    }
}
