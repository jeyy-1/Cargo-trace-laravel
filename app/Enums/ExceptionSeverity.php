<?php

namespace App\Enums;

enum ExceptionSeverity: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';
    case CRITICAL = 'CRITICAL';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LOW => 'bg-slate-100 text-slate-600 ring-slate-200',
            self::MEDIUM => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::HIGH => 'bg-orange-50 text-orange-700 ring-orange-200',
            self::CRITICAL => 'bg-rose-50 text-rose-700 ring-rose-200',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
