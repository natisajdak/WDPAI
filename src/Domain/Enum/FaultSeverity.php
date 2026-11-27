<?php

declare(strict_types=1);

namespace App\Domain\Enum;

/**
 * Wartości odpowiadają faults.severity. Usterka CRITICAL wyłącza wózek (wyzwalacz w bazie).
 */
enum FaultSeverity: string
{
    case Low = 'LOW';
    case Medium = 'MEDIUM';
    case Critical = 'CRITICAL';

    public function labelKey(): string
    {
        return 'fault.severity.' . strtolower($this->value);
    }
}
