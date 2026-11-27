<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\Entity\ChecklistItem;
use App\Repository\Contract\ChecklistRepositoryInterface;

final class InMemoryChecklistRepository implements ChecklistRepositoryInterface
{
    /** @var list<ChecklistItem> */
    public array $items;

    public function __construct()
    {
        $this->items = [
            new ChecklistItem(1, 'BRAKES', 'checklist.brakes', true),
            new ChecklistItem(2, 'HORN', 'checklist.horn', false),
            new ChecklistItem(3, 'TIRES', 'checklist.tires', false),
        ];
    }

    public function findActive(): array
    {
        return $this->items;
    }
}
