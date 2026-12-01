<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, EtaService $eta): View
    {
        $user = $request->user();
        $base = Shipment::query()->visibleTo($user);

        $statusCounts = (clone $base)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $statusLabels = [];
        $statusValues = [];
        $statusColors = [
            'CREATED' => '#94a3b8',
            'BOOKED' => '#0ea5e9',
            'PICKED_UP' => '#8b5cf6',
            'IN_TRANSIT' => '#f59e0b',
            'DELIVERED' => '#10b981',
        ];

        foreach (ShipmentStatus::cases() as $status) {
            $statusLabels[] = $status->label();
            $statusValues[] = (int) ($statusCounts[$status->value] ?? 0);
        }

        $total = (int) $statusCounts->sum();
        $delayedCount = (clone $base)->delayed()->count();

        $deliveredShipments = (clone $base)
            ->where('current_status', ShipmentStatus::DELIVERED->value)
            ->get(['expected_arrival', 'actual_arrival']);

        $ontimeHours = (float) config('cargotrace.delay.ontime_threshold_hours');
        $onTimeDelivered = $deliveredShipments->filter(
            fn (Shipment $shipment) => $shipment->actual_arrival !== null
                && $shipment->actual_arrival->getTimestamp()
                    <= $shipment->expected_arrival->getTimestamp() + ($ontimeHours * 3600)
        )->count();

        $onTimeRate = $deliveredShipments->isNotEmpty()
            ? (int) round($onTimeDelivered / $deliveredShipments->count() * 100)
            : null;

        $openExceptionsQuery = ShipmentException::query()
            ->whereHas('shipment', fn ($query) => $query->visibleTo($user))
            ->whereIn('status', ['OPEN', 'INVESTIGATING']);

        $openExceptions = (clone $openExceptionsQuery)->count();

        $delayHours = (clone $base)
            ->get(['expected_arrival', 'estimated_arrival', 'actual_arrival', 'current_status'])
            ->map(fn (Shipment $shipment) => $eta->analyze($shipment)['delay_hours'])
            ->filter(fn ($value) => $value !== null && $value > 0);

        $carrierRows = (clone $base)
            ->select('carrier_id', DB::raw('COUNT(*) as total'))
            ->groupBy('carrier_id')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $carrierNames = Carrier::query()
            ->whereIn('id', $carrierRows->pluck('carrier_id'))
            ->pluck('name', 'id');

        $trendStart = now()->subDays(13)->startOfDay();
        $trendRows = (clone $base)
            ->where('created_at', '>=', $trendStart)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $trendLabels = [];
        $trendValues = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $trendLabels[] = $day->format('d M');
            $trendValues[] = (int) ($trendRows[$day->toDateString()] ?? 0);
        }

        $tierColors = [
            'ON_TIME' => '#10b981',
            'LOW' => '#f59e0b',
            'MEDIUM' => '#fb923c',
            'HIGH' => '#ef4444',
            'UNKNOWN' => '#94a3b8',
        ];

        $mappedShipments = (clone $base)
            ->with(['origin', 'destination', 'customer', 'trackingEvents'])
            ->withCount('openExceptions')
            ->where('current_status', '!=', ShipmentStatus::DELIVERED->value)
            ->latest('updated_at')
            ->limit(60)
            ->get()
            ->map(function (Shipment $shipment) use ($eta, $statusColors, $tierColors, $user) {
                $origin = $shipment->origin;
                $destination = $shipment->destination;

                if ($origin?->latitude === null || $origin?->longitude === null
                    || $destination?->latitude === null || $destination?->longitude === null) {
                    return null;
                }

                $delay = $eta->analyze($shipment);
                $latestLocatedEvent = $shipment->trackingEvents
                    ->filter(fn ($event) => $event->hasCoordinates())
                    ->last();

                $currentLat = $shipment->current_latitude ?? $latestLocatedEvent?->latitude;
                $currentLng = $shipment->current_longitude ?? $latestLocatedEvent?->longitude;

                return [
                    'number' => $shipment->shipment_number,
                    'url' => route('shipments.show', $shipment),
                    'status' => $shipment->current_status->value,
                    'status_label' => $shipment->current_status->label(),
                    'color' => $statusColors[$shipment->current_status->value] ?? '#0ea5e9',
                    'origin' => [
                        'lat' => (float) $origin->latitude,
                        'lng' => (float) $origin->longitude,
                        'code' => $origin->code,
                        'name' => $origin->name,
                    ],
                    'destination' => [
                        'lat' => (float) $destination->latitude,
                        'lng' => (float) $destination->longitude,
                        'code' => $destination->code,
                        'name' => $destination->name,
                    ],
                    'current' => $currentLat !== null && $currentLng !== null
                        ? ['lat' => (float) $currentLat, 'lng' => (float) $currentLng]
                        : null,
                    'delayed' => $delay['tier']->isDelayed(),
                    'tier_label' => $delay['tier_label'],
                    'tier_color' => $tierColors[$delay['tier']->value] ?? '#94a3b8',
                    'exceptions' => (int) $shipment->open_exceptions_count,
                    'customer' => $user->isStaff()
                        ? ($shipment->customer?->company ?? $shipment->customer?->name)
                        : null,
                ];
            })
            ->filter()
            ->values();

        $networkMap = [
            'shipments' => $mappedShipments->all(),
            'stats' => [
                'active' => $mappedShipments->count(),
                'in_transit' => $mappedShipments->where('status', ShipmentStatus::IN_TRANSIT->value)->count(),
                'delayed' => $mappedShipments->where('delayed', true)->count(),
            ],
        ];

        return view('dashboard.index', [
            'user' => $user,
            'stats' => [
                'total' => $total,
                'in_transit' => (int) ($statusCounts[ShipmentStatus::IN_TRANSIT->value] ?? 0),
                'delivered' => (int) ($statusCounts[ShipmentStatus::DELIVERED->value] ?? 0),
                'delayed' => $delayedCount,
                'open_exceptions' => $openExceptions,
                'on_time_rate' => $onTimeRate,
                'avg_delay_hours' => $delayHours->isNotEmpty() ? round((float) $delayHours->avg(), 1) : 0.0,
                'exception_rate' => $total > 0 ? round($openExceptions / $total * 100, 1) : 0.0,
            ],
            'statusChart' => [
                'labels' => $statusLabels,
                'values' => $statusValues,
                'colors' => array_map(fn (ShipmentStatus $status) => $statusColors[$status->value], ShipmentStatus::cases()),
            ],
            'carrierChart' => [
                'labels' => $carrierRows->map(fn ($row) => $carrierNames[$row->carrier_id] ?? 'Unknown')->values()->all(),
                'values' => $carrierRows->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
            ],
            'trendChart' => [
                'labels' => $trendLabels,
                'values' => $trendValues,
            ],
            'networkMap' => $networkMap,
            'recentShipments' => (clone $base)
                ->with(['customer', 'carrier', 'origin', 'destination'])
                ->latest('updated_at')
                ->limit(6)
                ->get(),
            'recentExceptions' => (clone $openExceptionsQuery)
                ->with(['shipment', 'reporter'])
                ->orderByDesc('detected_at')
                ->limit(5)
                ->get(),
            'today' => Carbon::now(),
        ]);
    }
}
