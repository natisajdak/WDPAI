<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\ChecklistItem;

interface ChecklistRepositoryInterface
{
    /**
     * @return list<ChecklistItem> aktywne pozycje w kolejności sort_order
     */
    public function findActive(): array;
}
