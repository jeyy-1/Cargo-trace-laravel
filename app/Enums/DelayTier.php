<?php

namespace App\Enums;

/**
 * Computed delay tier. It is never stored on the shipment because it always
 * derives from expected_arrival versus estimated/actual arrival.
 */
enum DelayTier: string
{
    case ON_TIME = 'ON_TIME';
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';
    case UNKNOWN = 'UNKNOWN';

    public function label(): string
    {
        return match ($this) {
            self::ON_TIME => 'On Time',
            self::LOW => 'Low Delay',
            self::MEDIUM => 'Medium Delay',
            self::HIGH => 'High Delay',
            self::UNKNOWN => 'No ETA',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::ON_TIME => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::LOW => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::MEDIUM => 'bg-orange-50 text-orange-700 ring-orange-200',
            self::HIGH => 'bg-rose-50 text-rose-700 ring-rose-200',
            self::UNKNOWN => 'bg-slate-100 text-slate-500 ring-slate-200',
        };
    }

    public function isDelayed(): bool
    {
        return in_array($this, [self::LOW, self::MEDIUM, self::HIGH], true);
    }
}
