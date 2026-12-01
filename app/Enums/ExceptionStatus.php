<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

    /**
     * Resolved is terminal. OPEN may be resolved directly when the issue
     * was handled without a formal investigation step.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::OPEN => [self::INVESTIGATING, self::RESOLVED],
            self::INVESTIGATING => [self::RESOLVED],
            self::RESOLVED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OPEN => 'bg-rose-50 text-rose-700 ring-rose-200',
            self::INVESTIGATING => 'bg-amber-50 text-amber-800 ring-amber-200',
            self::RESOLVED => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
