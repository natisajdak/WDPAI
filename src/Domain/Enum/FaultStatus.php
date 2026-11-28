<?php

declare(strict_types=1);

namespace App\Domain\Enum;

/**
 * Cykl życia zgłoszenia (R10): OPEN → IN_PROGRESS → RESOLVED, a z OPEN i IN_PROGRESS także → REJECTED.
 */
enum FaultStatus: string
{
    case Open = 'OPEN';
    case InProgress = 'IN_PROGRESS';
    case Resolved = 'RESOLVED';
    case Rejected = 'REJECTED';

    public function labelKey(): string
    {
        return 'fault.status.' . strtolower($this->value);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::InProgress, self::Rejected],
            self::InProgress => [self::Resolved, self::Rejected],
            self::Resolved, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Zamknięte zgłoszenie musi mieć notatkę i datę zamknięcia (tak wymaga też CHECK w bazie).
     */
    public function isClosed(): bool
    {
        return $this === self::Resolved || $this === self::Rejected;
    }
}
