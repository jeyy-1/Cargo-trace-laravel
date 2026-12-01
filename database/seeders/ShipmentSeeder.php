<?php

namespace Database\Seeders;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Seeds one coherent demo world: Southeast Asia → Europe ocean freight.
 * Timelines are generated in chronological order and never overlap.
 */
class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $customers = User::where('role', UserRole::CUSTOMER->value)->get()->keyBy('email');
        $operators = User::where('role', UserRole::OPERATOR->value)->orderBy('id')->get();
        $admin = User::where('role', UserRole::ADMIN->value)->firstOrFail();
        $carriers = Carrier::all()->keyBy('code');
        $locations = Location::all()->keyBy('code');

        $counters = [];

        foreach ($this->definitions() as $index => $def) {
            $customer = $customers[$def['customer']];
            $carrier = $carriers[$def['carrier']];
            $origin = $locations[$def['origin']];
            $destination = $locations[$def['destination']];
            $status = ShipmentStatus::from($def['status']);
            $operator = $operators[$index % $operators->count()];

            $departure = $now->copy()->addDays($def['dep'])->setTime(9, 0);
            $expectedArrival = $now->copy()->addDays($def['arr'])->setTime(18, 0);
            $estimated = isset($def['eta_hours'])
                ? $expectedArrival->copy()->addHours($def['eta_hours'])
                : null;
            $actual = $status === ShipmentStatus::DELIVERED
                ? $expectedArrival->copy()->addHours($def['actual_hours'] ?? 0)
                : null;

            $createdAt = $departure->copy()->subDays(3);
            if ($createdAt->gt($now)) {
                $createdAt = $now->copy()->subHours(8);
            }

            $prefix = 'SHP-'.$createdAt->format('Ym').'-';
            $counters[$prefix] = ($counters[$prefix] ?? 0) + 1;
            $number = $prefix.str_pad((string) $counters[$prefix], 4, '0', STR_PAD_LEFT);

            $shipment = Shipment::create([
                'shipment_number' => $number,
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'cargo_type' => $def['cargo_type'],
                'weight_kg' => $def['weight_kg'],
                'volume_cbm' => $def['volume_cbm'],
                'expected_departure' => $departure,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimated,
                'actual_arrival' => $actual,
                'current_status' => $status,
                'notes' => $def['notes'] ?? null,
                'created_by' => $operator->id,
            ]);

            $events = $this->buildEvents($shipment, $def, $status, $departure, $createdAt, $actual, $now, $origin, $destination, $locations, $carrier, $operator);

            $lastEvent = $events[array_key_last($events)];
            $latestTimestamp = $lastEvent['time'];

            $exceptions = $this->createExceptions($shipment, $def['exceptions'] ?? [], $now, $createdAt, $operator, $admin, $latestTimestamp);

            $lastKnownLocation = $lastEvent['location'];
            $shipment->timestamps = false;
            $shipment->forceFill([
                'current_latitude' => $lastKnownLocation?->latitude ?? $origin->latitude,
                'current_longitude' => $lastKnownLocation?->longitude ?? $origin->longitude,
                'created_at' => $createdAt,
                'updated_at' => $latestTimestamp,
            ])->save();

            $this->createItems($shipment, $def['cargo_type'], $index);

            $this->createNotifications($shipment, $customer, $lastEvent, $exceptions, $admin, $operators);

            $this->createAuditTrail($shipment, $operator, $lastEvent, $exceptions);
        }

        // Leave a realistic mix of read and unread notifications.
        Notification::query()
            ->whereNull('read_at')
            ->where('created_at', '<', $now->copy()->subHours(20))
            ->update(['read_at' => $now->copy()->subHours(18)]);

        foreach ([$admin, ...$operators] as $staff) {
            AuditLog::create([
                'user_id' => $staff->id,
                'action' => 'auth.login',
                'entity_type' => User::class,
                'entity_id' => $staff->id,
                'description' => "{$staff->name} signed in.",
                'created_at' => $now->copy()->subHours(random_int(2, 30)),
            ]);
        }
    }

    /**
     * @return array<int, array{status: ShipmentStatus, time: Carbon, location: ?Location, description: string}>
     */
    private function buildEvents(
        Shipment $shipment,
        array $def,
        ShipmentStatus $status,
        Carbon $departure,
        Carbon $createdAt,
        ?Carbon $actual,
        Carbon $now,
        Location $origin,
        Location $destination,
        $locations,
        Carrier $carrier,
        User $operator,
    ): array {
        $events = [];

        $events[] = [
            'status' => ShipmentStatus::CREATED,
            'time' => $createdAt->copy()->addMinutes(20),
            'location' => $origin,
            'description' => 'Shipment registered and awaiting carrier booking.',
        ];

        if ($status->stepIndex() >= ShipmentStatus::BOOKED->stepIndex()) {
            $bookedTime = $departure->copy()->subDay();
            if ($bookedTime->gt($now)) {
                $bookedTime = $now->copy()->subHours(3);
            }
            if ($bookedTime->lte($createdAt)) {
                $bookedTime = $createdAt->copy()->addHours(3);
            }

            $events[] = [
                'status' => ShipmentStatus::BOOKED,
                'time' => $bookedTime,
                'location' => $origin,
                'description' => "Space confirmed with {$carrier->name} (booking {$carrier->code}-{$shipment->shipment_number}).",
            ];
        }

        if ($status->stepIndex() >= ShipmentStatus::PICKED_UP->stepIndex()) {
            $events[] = [
                'status' => ShipmentStatus::PICKED_UP,
                'time' => $departure->copy(),
                'location' => $origin,
                'description' => "Cargo collected at {$origin->name} and moved to the export yard.",
            ];
        }

        if ($status->stepIndex() >= ShipmentStatus::IN_TRANSIT->stepIndex()) {
            $end = $actual ?? $now;
            if ($end->lte($departure)) {
                $end = $departure->copy()->addDay();
                if ($end->gt($now)) {
                    $end = $now->copy();
                }
            }

            $span = $end->getTimestamp() - $departure->getTimestamp();

            $events[] = [
                'status' => ShipmentStatus::IN_TRANSIT,
                'time' => $departure->copy()->addSeconds((int) ($span * 0.08)),
                'location' => $origin,
                'description' => "Vessel departed {$origin->name} bound for {$destination->country}.",
            ];

            $waypoints = $def['waypoints'] ?? [];
            $count = count($waypoints);

            if ($count > 0) {
                $fractions = match ($count) {
                    1 => [0.7],
                    2 => [0.3, 0.65],
                    3 => [0.22, 0.45, 0.7],
                    default => [0.2, 0.4, 0.6, 0.8],
                };

                foreach ($waypoints as $i => $code) {
                    $waypoint = $locations[$code] ?? null;
                    if ($waypoint === null) {
                        continue;
                    }

                    $fraction = $fractions[$i] ?? (0.2 * ($i + 1));
                    $events[] = [
                        'status' => ShipmentStatus::IN_TRANSIT,
                        'time' => $departure->copy()->addSeconds((int) ($span * $fraction)),
                        'location' => $waypoint,
                        'description' => "Cargo transiting {$waypoint->name}; position confirmed by {$carrier->name}.",
                    ];
                }
            }
        }

        if ($status === ShipmentStatus::DELIVERED && $actual !== null) {
            $events[] = [
                'status' => ShipmentStatus::DELIVERED,
                'time' => $actual->copy(),
                'location' => $destination,
                'description' => "Cargo discharged at {$destination->name} and released to the consignee.",
            ];
        }

        usort($events, fn ($a, $b) => $a['time']->getTimestamp() <=> $b['time']->getTimestamp());

        foreach ($events as $event) {
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $event['status'],
                'location_id' => $event['location']?->id,
                'location_name' => $event['location']?->name,
                'latitude' => $event['location']?->latitude,
                'longitude' => $event['location']?->longitude,
                'event_time' => $event['time'],
                'description' => $event['description'],
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);
        }

        return $events;
    }

    /**
     * @return array<int, ShipmentException>
     */
    private function createExceptions(
        Shipment $shipment,
        array $definitions,
        Carbon $now,
        Carbon $createdAt,
        User $operator,
        User $admin,
        Carbon &$latestTimestamp,
    ): array {
        $exceptions = [];

        foreach ($definitions as $def) {
            $detectedAt = $now->copy()->addHours($def['detected_hours']);
            if ($detectedAt->lte($createdAt)) {
                $detectedAt = $createdAt->copy()->addHour();
            }

            $status = ExceptionStatus::from($def['status']);
            $resolvedAt = null;
            $resolvedBy = null;

            if ($status === ExceptionStatus::RESOLVED) {
                $resolvedAt = $now->copy()->addHours($def['resolved_hours'] ?? -2);
                if ($resolvedAt->lte($detectedAt)) {
                    $resolvedAt = $detectedAt->copy()->addHours(4);
                }
                if ($resolvedAt->gt($now)) {
                    $resolvedAt = $now->copy()->subHour();
                }
                $resolvedBy = $admin->id;
                if ($resolvedAt->gt($latestTimestamp)) {
                    $latestTimestamp = $resolvedAt;
                }
            }

            $exceptions[] = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => ExceptionType::from($def['type']),
                'severity' => ExceptionSeverity::from($def['severity']),
                'status' => $status,
                'description' => $def['description'],
                'detected_at' => $detectedAt,
                'resolved_at' => $resolvedAt,
                'reported_by' => $operator->id,
                'resolved_by' => $resolvedBy,
                'resolution_notes' => $def['resolution_notes'] ?? null,
            ]);
        }

        return $exceptions;
    }

    private function createItems(Shipment $shipment, string $cargoType, int $index): void
    {
        $catalog = [
            'electronics' => [
                ['Industrial LED display panels', 240, 6200, 184000],
                ['Control circuit boards', 500, 900, 72500],
            ],
            'textile' => [
                ['Cotton fabric rolls', 820, 4300, 96800],
                ['Finished apparel cartons', 350, 2400, 54000],
            ],
            'machinery' => [
                ['CNC machining modules', 12, 9800, 410000],
                ['Hydraulic pump units', 40, 2600, 128000],
            ],
            'perishable' => [
                ['Frozen tuna loins (reefer)', 600, 5400, 132000],
                ['Chilled dairy cartons', 300, 1800, 38000],
            ],
            'automotive' => [
                ['Brake caliper assemblies', 900, 4700, 158000],
                ['EV battery modules', 60, 3900, 240000],
            ],
            'pharmaceutical' => [
                ['Temperature-controlled vaccine vials', 1500, 1200, 320000],
                ['Medical device kits', 220, 900, 78000],
            ],
            'general' => [
                ['Consumer goods pallets', 120, 5200, 62000],
            ],
        ];

        $items = $catalog[$cargoType] ?? $catalog['general'];
        $take = $index % 2 === 0 ? 2 : 1;
        $selected = array_slice($items, 0, $take);

        foreach ($selected as [$description, $quantity, $weight, $value]) {
            $shipment->items()->create([
                'description' => $description,
                'quantity' => $quantity,
                'weight_kg' => $weight,
                'declared_value_usd' => $value,
            ]);
        }
    }

    private function createNotifications(
        Shipment $shipment,
        User $customer,
        array $lastEvent,
        array $exceptions,
        User $admin,
        $operators,
    ): void {
        $notification = Notification::create([
            'user_id' => $customer->id,
            'title' => "Shipment {$shipment->shipment_number} – {$lastEvent['status']->label()}",
            'message' => "Your shipment is {$lastEvent['status']->label()} at {$lastEvent['location']?->name}.",
            'type' => $lastEvent['status'] === ShipmentStatus::DELIVERED ? 'success' : 'info',
            'shipment_id' => $shipment->id,
        ]);
        $notification->forceFill(['created_at' => $lastEvent['time']])->save();

        foreach ($exceptions as $exception) {
            if ($exception->status === ExceptionStatus::RESOLVED) {
                continue;
            }

            $customerNotice = Notification::create([
                'user_id' => $customer->id,
                'title' => "Issue reported for {$shipment->shipment_number}",
                'message' => "{$exception->type->label()} ({$exception->severity->value}) is being handled by our operations team.",
                'type' => 'warning',
                'shipment_id' => $shipment->id,
            ]);
            $customerNotice->forceFill(['created_at' => $exception->detected_at->copy()->addHours(2)])->save();

            $staffNotice = Notification::create([
                'user_id' => $admin->id,
                'title' => "New exception: {$exception->type->label()}",
                'message' => "{$exception->type->label()} on {$shipment->shipment_number} needs attention.",
                'type' => 'danger',
                'shipment_id' => $shipment->id,
            ]);
            $staffNotice->forceFill(['created_at' => $exception->detected_at->copy()->addHour()])->save();

            $operator = $operators->first();
            if ($operator !== null) {
                $operatorNotice = Notification::create([
                    'user_id' => $operator->id,
                    'title' => "Exception assigned: {$shipment->shipment_number}",
                    'message' => "{$exception->type->label()} ({$exception->severity->value}) reported. Please review.",
                    'type' => 'warning',
                    'shipment_id' => $shipment->id,
                ]);
                $operatorNotice->forceFill(['created_at' => $exception->detected_at->copy()->addMinutes(90)])->save();
            }
        }
    }

    private function createAuditTrail(Shipment $shipment, User $operator, array $lastEvent, array $exceptions): void
    {
        AuditLog::create([
            'user_id' => $operator->id,
            'action' => 'shipment.created',
            'entity_type' => Shipment::class,
            'entity_id' => $shipment->id,
            'description' => "Created shipment {$shipment->shipment_number}.",
            'new_values' => ['shipment_number' => $shipment->shipment_number, 'status' => ShipmentStatus::CREATED->value],
            'created_at' => $lastEvent['time']->copy()->subDays(2),
        ]);

        AuditLog::create([
            'user_id' => $operator->id,
            'action' => 'tracking.created',
            'entity_type' => Shipment::class,
            'entity_id' => $shipment->id,
            'description' => "Added {$lastEvent['status']->value} event for {$shipment->shipment_number}.",
            'new_values' => [
                'status' => $lastEvent['status']->value,
                'event_time' => $lastEvent['time']->toDateTimeString(),
                'location' => $lastEvent['location']?->name,
            ],
            'created_at' => $lastEvent['time'],
        ]);

        foreach ($exceptions as $exception) {
            AuditLog::create([
                'user_id' => $exception->reported_by,
                'action' => 'exception.opened',
                'entity_type' => ShipmentException::class,
                'entity_id' => $exception->id,
                'description' => "Opened {$exception->type->label()} exception for {$shipment->shipment_number}.",
                'new_values' => ['type' => $exception->type->value, 'severity' => $exception->severity->value],
                'created_at' => $exception->detected_at,
            ]);

            if ($exception->resolved_at !== null) {
                AuditLog::create([
                    'user_id' => $exception->resolved_by,
                    'action' => 'exception.updated',
                    'entity_type' => ShipmentException::class,
                    'entity_id' => $exception->id,
                    'description' => "Resolved exception #{$exception->id} on {$shipment->shipment_number}.",
                    'new_values' => ['status' => ExceptionStatus::RESOLVED->value],
                    'created_at' => $exception->resolved_at,
                ]);
            }
        }
    }

    private function definitions(): array
    {
        return [
            // --- IN TRANSIT ---
            [
                'customer' => 'customer@cargotrace.test', 'carrier' => 'NOL', 'origin' => 'IDJKT', 'destination' => 'NLRTM',
                'cargo_type' => 'electronics', 'weight_kg' => 12450, 'volume_cbm' => 48,
                'status' => 'IN_TRANSIT', 'dep' => -18, 'arr' => 9, 'eta_hours' => 52,
                'waypoints' => ['SGSIN', 'LKCMB', 'EGSZZ', 'ESALG'],
                'notes' => 'Priority electronics consignment for the Rotterdam distribution centre.',
                'exceptions' => [[
                    'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'status' => 'OPEN',
                    'description' => 'Dutch customs requested additional commercial invoice details before release.',
                    'detected_hours' => -30,
                ]],
            ],
            [
                'customer' => 'maya@cargotrace.test', 'carrier' => 'SLS', 'origin' => 'MYPKG', 'destination' => 'BEANR',
                'cargo_type' => 'textile', 'weight_kg' => 8300, 'volume_cbm' => 37,
                'status' => 'IN_TRANSIT', 'dep' => -15, 'arr' => 10, 'eta_hours' => 30,
                'waypoints' => ['SGSIN', 'LKCMB', 'EGSZZ'],
                'exceptions' => [[
                    'type' => 'WEATHER_DELAY', 'severity' => 'MEDIUM', 'status' => 'INVESTIGATING',
                    'description' => 'Monsoon swell forced a slower sailing speed between Colombo and Suez.',
                    'detected_hours' => -50,
                ]],
            ],
            [
                'customer' => 'rizky@cargotrace.test', 'carrier' => 'NOL', 'origin' => 'IDSUB', 'destination' => 'DEHAM',
                'cargo_type' => 'machinery', 'weight_kg' => 21800, 'volume_cbm' => 64,
                'status' => 'IN_TRANSIT', 'dep' => -21, 'arr' => 6, 'eta_hours' => 110,
                'waypoints' => ['SGSIN', 'EGSZZ'],
                'notes' => 'Overweight modules; verified lifting plan attached to booking.',
            ],
            [
                'customer' => 'clara@cargotrace.test', 'carrier' => 'MFR', 'origin' => 'SGSIN', 'destination' => 'NLRTM',
                'cargo_type' => 'perishable', 'weight_kg' => 6400, 'volume_cbm' => 28,
                'status' => 'IN_TRANSIT', 'dep' => -12, 'arr' => 14, 'eta_hours' => -18,
                'waypoints' => ['LKCMB', 'EGSZZ'],
                'notes' => 'Reefer container kept at -18°C; temperature logs checked twice daily.',
            ],
            [
                'customer' => 'daniel@cargotrace.test', 'carrier' => 'EBL', 'origin' => 'IDJKT', 'destination' => 'FRLEH',
                'cargo_type' => 'automotive', 'weight_kg' => 9800, 'volume_cbm' => 41,
                'status' => 'IN_TRANSIT', 'dep' => -16, 'arr' => 8, 'eta_hours' => 12,
                'waypoints' => ['SGSIN', 'EGSZZ', 'ESALG'],
                'exceptions' => [[
                    'type' => 'PORT_CONGESTION', 'severity' => 'MEDIUM', 'status' => 'OPEN',
                    'description' => 'Berth waiting time at Le Havre increased to 36 hours.',
                    'detected_hours' => -20,
                ]],
            ],
            [
                'customer' => 'nadia@cargotrace.test', 'carrier' => 'EBL', 'origin' => 'VNSGN', 'destination' => 'ITGOA',
                'cargo_type' => 'pharmaceutical', 'weight_kg' => 3200, 'volume_cbm' => 18,
                'status' => 'IN_TRANSIT', 'dep' => -10, 'arr' => 17, 'eta_hours' => 3,
                'waypoints' => ['SGSIN', 'EGSZZ'],
                'notes' => 'GDP-compliant shipment with calibrated data logger.',
            ],
            [
                'customer' => 'customer@cargotrace.test', 'carrier' => 'MFR', 'origin' => 'IDJKT', 'destination' => 'BEANR',
                'cargo_type' => 'electronics', 'weight_kg' => 7600, 'volume_cbm' => 33,
                'status' => 'IN_TRANSIT', 'dep' => -13, 'arr' => 12, 'eta_hours' => 26,
                'waypoints' => ['SGSIN', 'LKCMB', 'EGSZZ'],
            ],
            [
                'customer' => 'clara@cargotrace.test', 'carrier' => 'SLS', 'origin' => 'SGSIN', 'destination' => 'ESVLC',
                'cargo_type' => 'perishable', 'weight_kg' => 5400, 'volume_cbm' => 24,
                'status' => 'IN_TRANSIT', 'dep' => -9, 'arr' => 15, 'eta_hours' => 0,
                'waypoints' => ['LKCMB', 'EGSZZ', 'ESALG'],
            ],

            // --- PICKED UP ---
            [
                'customer' => 'rizky@cargotrace.test', 'carrier' => 'NOL', 'origin' => 'IDSUB', 'destination' => 'NLRTM',
                'cargo_type' => 'machinery', 'weight_kg' => 17200, 'volume_cbm' => 58,
                'status' => 'PICKED_UP', 'dep' => -2, 'arr' => 27, 'eta_hours' => 8,
                'notes' => 'Container inspection flagged a dented door panel before loading.',
                'exceptions' => [[
                    'type' => 'DAMAGED', 'severity' => 'CRITICAL', 'status' => 'INVESTIGATING',
                    'description' => 'Dented container door panel found during pre-loading inspection.',
                    'detected_hours' => -18,
                ]],
            ],
            [
                'customer' => 'maya@cargotrace.test', 'carrier' => 'SLS', 'origin' => 'IDJKT', 'destination' => 'DEHAM',
                'cargo_type' => 'textile', 'weight_kg' => 6100, 'volume_cbm' => 30,
                'status' => 'PICKED_UP', 'dep' => -1, 'arr' => 25, 'eta_hours' => -6,
            ],
            [
                'customer' => 'daniel@cargotrace.test', 'carrier' => 'EBL', 'origin' => 'MYPKG', 'destination' => 'BEANR',
                'cargo_type' => 'automotive', 'weight_kg' => 8800, 'volume_cbm' => 36,
                'status' => 'PICKED_UP', 'dep' => -3, 'arr' => 22, 'eta_hours' => 14,
            ],
            [
                'customer' => 'nadia@cargotrace.test', 'carrier' => 'MFR', 'origin' => 'VNSGN', 'destination' => 'FRLEH',
                'cargo_type' => 'pharmaceutical', 'weight_kg' => 2700, 'volume_cbm' => 14,
                'status' => 'PICKED_UP', 'dep' => -1, 'arr' => 28, 'eta_hours' => 0,
            ],

            // --- BOOKED ---
            [
                'customer' => 'customer@cargotrace.test', 'carrier' => 'NOL', 'origin' => 'IDJKT', 'destination' => 'NLRTM',
                'cargo_type' => 'electronics', 'weight_kg' => 5400, 'volume_cbm' => 22,
                'status' => 'BOOKED', 'dep' => 4, 'arr' => 30, 'eta_hours' => null,
            ],
            [
                'customer' => 'clara@cargotrace.test', 'carrier' => 'MFR', 'origin' => 'SGSIN', 'destination' => 'BEANR',
                'cargo_type' => 'perishable', 'weight_kg' => 4300, 'volume_cbm' => 20,
                'status' => 'BOOKED', 'dep' => 3, 'arr' => 26, 'eta_hours' => null,
                'notes' => 'Reefer plug confirmed at berth 4.',
            ],
            [
                'customer' => 'maya@cargotrace.test', 'carrier' => 'SLS', 'origin' => 'MYPKG', 'destination' => 'ESVLC',
                'cargo_type' => 'textile', 'weight_kg' => 7200, 'volume_cbm' => 34,
                'status' => 'BOOKED', 'dep' => 6, 'arr' => 33, 'eta_hours' => null,
            ],

            // --- CREATED ---
            [
                'customer' => 'rizky@cargotrace.test', 'carrier' => 'NOL', 'origin' => 'IDSUB', 'destination' => 'DEHAM',
                'cargo_type' => 'machinery', 'weight_kg' => 19800, 'volume_cbm' => 62,
                'status' => 'CREATED', 'dep' => 7, 'arr' => 38, 'eta_hours' => null,
            ],
            [
                'customer' => 'daniel@cargotrace.test', 'carrier' => 'EBL', 'origin' => 'IDJKT', 'destination' => 'ITGOA',
                'cargo_type' => 'automotive', 'weight_kg' => 6600, 'volume_cbm' => 26,
                'status' => 'CREATED', 'dep' => 9, 'arr' => 40, 'eta_hours' => null,
            ],
            [
                'customer' => 'nadia@cargotrace.test', 'carrier' => 'MFR', 'origin' => 'SGSIN', 'destination' => 'NLRTM',
                'cargo_type' => 'pharmaceutical', 'weight_kg' => 2100, 'volume_cbm' => 11,
                'status' => 'CREATED', 'dep' => 5, 'arr' => 35, 'eta_hours' => null,
            ],
            [
                'customer' => 'customer@cargotrace.test', 'carrier' => 'SLS', 'origin' => 'VNSGN', 'destination' => 'FRLEH',
                'cargo_type' => 'electronics', 'weight_kg' => 8900, 'volume_cbm' => 39,
                'status' => 'CREATED', 'dep' => 11, 'arr' => 44, 'eta_hours' => null,
            ],

            // --- DELIVERED ---
            [
                'customer' => 'customer@cargotrace.test', 'carrier' => 'NOL', 'origin' => 'IDJKT', 'destination' => 'NLRTM',
                'cargo_type' => 'electronics', 'weight_kg' => 11200, 'volume_cbm' => 45,
                'status' => 'DELIVERED', 'dep' => -45, 'arr' => -16, 'actual_hours' => 30,
                'waypoints' => ['SGSIN', 'LKCMB', 'EGSZZ', 'ESALG'],
                'exceptions' => [[
                    'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'status' => 'RESOLVED',
                    'description' => 'Customs hold due to a missing certificate of origin.',
                    'detected_hours' => -400, 'resolved_hours' => -372,
                    'resolution_notes' => 'Certificate of origin re-issued by the chamber of commerce and accepted by customs.',
                ]],
            ],
            [
                'customer' => 'maya@cargotrace.test', 'carrier' => 'SLS', 'origin' => 'MYPKG', 'destination' => 'BEANR',
                'cargo_type' => 'textile', 'weight_kg' => 5900, 'volume_cbm' => 27,
                'status' => 'DELIVERED', 'dep' => -48, 'arr' => -20, 'actual_hours' => 5,
                'waypoints' => ['SGSIN', 'LKCMB', 'EGSZZ'],
            ],
            [
                'customer' => 'clara@cargotrace.test', 'carrier' => 'MFR', 'origin' => 'SGSIN', 'destination' => 'ESVLC',
                'cargo_type' => 'perishable', 'weight_kg' => 3800, 'volume_cbm' => 18,
                'status' => 'DELIVERED', 'dep' => -39, 'arr' => -12, 'actual_hours' => -14,
                'waypoints' => ['LKCMB', 'EGSZZ', 'ESALG'],
                'exceptions' => [[
                    'type' => 'DOCUMENTATION_ISSUE', 'severity' => 'LOW', 'status' => 'RESOLVED',
                    'description' => 'Phytosanitary certificate arrived two hours after vessel departure.',
                    'detected_hours' => -300, 'resolved_hours' => -288,
                    'resolution_notes' => 'Certificate transmitted electronically and validated by the Spanish authority.',
                ]],
            ],
            [
                'customer' => 'daniel@cargotrace.test', 'carrier' => 'EBL', 'origin' => 'IDJKT', 'destination' => 'FRLEH',
                'cargo_type' => 'automotive', 'weight_kg' => 7400, 'volume_cbm' => 32,
                'status' => 'DELIVERED', 'dep' => -52, 'arr' => -24, 'actual_hours' => 12,
                'waypoints' => ['SGSIN', 'EGSZZ', 'ESALG'],
            ],
            [
                'customer' => 'nadia@cargotrace.test', 'carrier' => 'EBL', 'origin' => 'VNSGN', 'destination' => 'ITGOA',
                'cargo_type' => 'pharmaceutical', 'weight_kg' => 2900, 'volume_cbm' => 15,
                'status' => 'DELIVERED', 'dep' => -36, 'arr' => -9, 'actual_hours' => 2,
                'waypoints' => ['SGSIN', 'EGSZZ'],
                'exceptions' => [[
                    'type' => 'MISROUTED', 'severity' => 'HIGH', 'status' => 'RESOLVED',
                    'description' => 'Container was offloaded at an unplanned feeder port.',
                    'detected_hours' => -250, 'resolved_hours' => -230,
                    'resolution_notes' => 'Carrier arranged the next feeder sailing; delivery was not affected.',
                ]],
            ],
            [
                'customer' => 'rizky@cargotrace.test', 'carrier' => 'NOL', 'origin' => 'IDSUB', 'destination' => 'NLRTM',
                'cargo_type' => 'machinery', 'weight_kg' => 16000, 'volume_cbm' => 55,
                'status' => 'DELIVERED', 'dep' => -44, 'arr' => -15, 'actual_hours' => -30,
                'waypoints' => ['SGSIN', 'LKCMB', 'EGSZZ', 'ESALG'],
            ],
            [
                'customer' => 'clara@cargotrace.test', 'carrier' => 'SLS', 'origin' => 'SGSIN', 'destination' => 'NLRTM',
                'cargo_type' => 'perishable', 'weight_kg' => 4700, 'volume_cbm' => 21,
                'status' => 'DELIVERED', 'dep' => -34, 'arr' => -6, 'actual_hours' => 26,
                'waypoints' => ['LKCMB', 'EGSZZ', 'ESALG'],
            ],
        ];
    }
}
