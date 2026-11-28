<?php

declare(strict_types=1);

namespace App\Domain\Query;

use App\Domain\Enum\FaultSeverity;
use App\Domain\Enum\FaultStatus;

/**
 * Filtry listy usterek z adresu: /faults?status=OPEN&severity=CRITICAL&forklift=4.
 */
final class FaultFilter
{
    public function __construct(
        public readonly ?FaultStatus $status = null,
        public readonly ?FaultSeverity $severity = null,
        public readonly ?int $forkliftId = null,
    ) {
    }

    /**
     * @param array<string, string> $query
     * @throws InvalidFilterException
     */
    public static function fromQuery(array $query): self
    {
        $value = static fn (string $key): ?string => isset($query[$key]) && trim($query[$key]) !== '' ? trim($query[$key]) : null;
        $status = $value('status');
        $severity = $value('severity');
        $forklift = $value('forklift');

        return new self(
            status: $status === null ? null : (FaultStatus::tryFrom($status) ?? throw new InvalidFilterException('status')),
            severity: $severity === null ? null : (FaultSeverity::tryFrom($severity) ?? throw new InvalidFilterException('severity')),
            forkliftId: $forklift === null ? null : (filter_var($forklift, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: throw new InvalidFilterException('forklift')),
        );
    }

    /**
     * @return array<string, string|int|null>
     */
    public function toQuery(): array
    {
        return ['status' => $this->status?->value, 'severity' => $this->severity?->value, 'forklift' => $this->forkliftId];
    }

    public function isFiltered(): bool
    {
        return $this->status !== null || $this->severity !== null || $this->forkliftId !== null;
    }
}
