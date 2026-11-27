<?php

declare(strict_types=1);

namespace Tests\Fake;

use App\Domain\ValueObject\NewFault;
use App\Repository\Contract\FaultRepositoryInterface;

final class InMemoryFaultRepository implements FaultRepositoryInterface
{
    /** @var list<NewFault> */
    public array $created = [];

    public function create(NewFault $fault): int
    {
        $this->created[] = $fault;

        return count($this->created);
    }
}
