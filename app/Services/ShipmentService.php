<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    /** Fields an operator may edit. Status is NOT among them. */
    private const EDITABLE_FIELDS = [
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'weight_kg',
        'volume_cbm',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'notes',
    ];

    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $shipment = Shipment::create([
                ...Arr::only($data, self::EDITABLE_FIELDS),
                'shipment_number' => $this->nextShipmentNumber(),
                'current_status' => ShipmentStatus::CREATED,
                'created_by' => $actor->id,
            ]);

            $this->syncItems($shipment, $data['items'] ?? []);

            // The lifecycle starts with an immutable CREATED tracking event.
            $origin = $shipment->origin;
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => ShipmentStatus::CREATED,
                'location_id' => $origin?->id,
                'location_name' => $origin?->name,
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'event_time' => now(),
                'description' => 'Shipment registered and awaiting carrier booking.',
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            $this->notifications->toUser(
                $shipment->customer,
                'Shipment created',
                "Shipment {$shipment->shipment_number} has been registered and is awaiting booking.",
                'info',
                $shipment,
            );

            $this->audit->log(
                $actor,
                'shipment.created',
                $shipment,
                "Created shipment {$shipment->shipment_number}.",
                null,
                ['shipment_number' => $shipment->shipment_number, 'status' => ShipmentStatus::CREATED->value],
            );

            return $shipment->load(['origin', 'destination', 'carrier', 'customer']);
        });
    }

    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $old = Arr::only($shipment->getAttributes(), self::EDITABLE_FIELDS);
            $oldEta = $shipment->estimated_arrival;

            $shipment->fill(Arr::only($data, self::EDITABLE_FIELDS));
            $shipment->save();

            if (array_key_exists('items', $data)) {
                $shipment->items()->delete();
                $this->syncItems($shipment, $data['items'] ?? []);
            }

            $etaChanged = (string) $oldEta !== (string) $shipment->estimated_arrival;
            if ($etaChanged) {
                $this->notifications->toUser(
                    $shipment->customer,
                    'Estimated arrival updated',
                    "The ETA for {$shipment->shipment_number} has been updated to "
                        .($shipment->estimated_arrival?->format('d M Y H:i') ?? 'not available').'.',
                    'warning',
                    $shipment,
                );
            }

            $this->audit->log(
                $actor,
                'shipment.updated',
                $shipment,
                "Updated shipment {$shipment->shipment_number}.",
                $old,
                Arr::only($shipment->getAttributes(), self::EDITABLE_FIELDS),
            );

            return $shipment;
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->audit->log(
                $actor,
                'shipment.deleted',
                $shipment,
                "Archived shipment {$shipment->shipment_number}.",
                ['status' => $shipment->current_status->value],
                ['deleted' => true],
            );

            $shipment->delete();
        });
    }

    /**
     * Sequential per-month number, e.g. SHP-202612-0007. The unique index on
     * shipments.shipment_number is the final guard against duplicates.
     */
    public function nextShipmentNumber(): string
    {
        $prefix = 'SHP-'.now()->format('Ym').'-';

        $latest = Shipment::withTrashed()
            ->where('shipment_number', 'like', $prefix.'%')
            ->orderByDesc('shipment_number')
            ->value('shipment_number');

        $next = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        do {
            $candidate = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Shipment::withTrashed()->where('shipment_number', $candidate)->exists());

        return $candidate;
    }

    private function syncItems(Shipment $shipment, array $items): void
    {
        foreach ($items as $item) {
            if (blank($item['description'] ?? null)) {
                continue;
            }

            $shipment->items()->create([
                'description' => $item['description'],
                'quantity' => (int) ($item['quantity'] ?? 1),
                'weight_kg' => $item['weight_kg'] ?? null,
                'declared_value_usd' => $item['declared_value_usd'] ?? null,
            ]);
        }
    }
}
