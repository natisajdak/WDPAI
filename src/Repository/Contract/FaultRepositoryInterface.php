<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\ValueObject\NewFault;

interface FaultRepositoryInterface
{
    /**
     * Usterka CRITICAL uruchamia w bazie wyzwalacz trg_faults_critical_after_insert (wyłączenie wózka).
     *
     * @return int id usterki
     */
    public function create(NewFault $fault): int;
}
