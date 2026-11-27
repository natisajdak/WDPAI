<?php

declare(strict_types=1);

namespace App\Repository\Pg;

use App\Database\Database;
use App\Domain\Entity\ChecklistItem;
use App\Repository\Contract\ChecklistRepositoryInterface;

final class PgChecklistRepository implements ChecklistRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findActive(): array
    {
        return array_map(
            static fn (array $row): ChecklistItem => new ChecklistItem(
                (int) $row['id'],
                (string) $row['code'],
                (string) $row['label_key'],
                (bool) $row['is_critical'],
            ),
            $this->database->fetchAll('SELECT id, code, label_key, is_critical FROM checklist_items WHERE is_active ORDER BY sort_order, id'),
        );
    }
}
