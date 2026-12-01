<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case CREATED = 'CREATED';
    case BOOKED = 'BOOKED';
    case PICKED_UP = 'PICKED_UP';
    case IN_TRANSIT = 'IN_TRANSIT';
    case DELIVERED = 'DELIVERED';

    /**
     * The only status transitions allowed by the shipment lifecycle.
     * Anything not listed here must be rejected by TrackingService.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::CREATED => [self::BOOKED],
            self::BOOKED => [self::PICKED_UP],
            self::PICKED_UP => [self::IN_TRANSIT],
            self::IN_TRANSIT => [self::DELIVERED],
            self::DELIVERED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function stepIndex(): int
    {
        return match ($this) {
            self::CREATED => 0,
            self::BOOKED => 1,
            self::PICKED_UP => 2,
            self::IN_TRANSIT => 3,
            self::DELIVERED => 4,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'Created',
            self::BOOKED => 'Booked',
            self::PICKED_UP => 'Picked Up',
            self::IN_TRANSIT => 'In Transit',
            self::DELIVERED => 'Delivered',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::CREATED => 'bg-slate-100 text-slate-700 ring-slate-200',
            self::BOOKED => 'bg-sky-50 text-sky-700 ring-sky-200',
            self::PICKED_UP => 'bg-violet-50 text-violet-700 ring-violet-200',
            self::IN_TRANSIT => 'bg-amber-50 text-amber-800 ring-amber-200',
            self::DELIVERED => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::CREATED => 'bg-slate-400',
            self::BOOKED => 'bg-sky-500',
            self::PICKED_UP => 'bg-violet-500',
            self::IN_TRANSIT => 'bg-amber-500',
            self::DELIVERED => 'bg-emerald-500',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
