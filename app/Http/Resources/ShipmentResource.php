<?php

namespace App\Http\Resources;

use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Shipment */
class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $delay = app(EtaService::class)->analyze($this->resource);

        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'status' => $this->current_status->value,
            'status_label' => $this->current_status->label(),
            'progress_percent' => $this->progressPercent(),
            'customer' => new UserResource($this->whenLoaded('customer')),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin' => new LocationResource($this->whenLoaded('origin')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'cargo_type' => $this->cargo_type,
            'cargo_type_label' => config('cargotrace.cargo_types')[$this->cargo_type] ?? $this->cargo_type,
            'weight_kg' => (float) $this->weight_kg,
            'volume_cbm' => $this->volume_cbm !== null ? (float) $this->volume_cbm : null,
            'expected_departure' => $this->expected_departure?->toIso8601String(),
            'expected_arrival' => $this->expected_arrival?->toIso8601String(),
            'estimated_arrival' => $this->estimated_arrival?->toIso8601String(),
            'actual_arrival' => $this->actual_arrival?->toIso8601String(),
            'current_location' => $this->current_latitude !== null && $this->current_longitude !== null
                ? ['latitude' => $this->current_latitude, 'longitude' => $this->current_longitude]
                : null,
            'delay' => [
                'is_delayed' => $delay['delayed'],
                'hours' => $delay['delay_hours'],
                'tier' => $delay['tier']->value,
                'tier_label' => $delay['tier_label'],
                'reason' => $delay['reason'],
            ],
            'notes' => $this->notes,
            'items' => ShipmentItemResource::collection($this->whenLoaded('items')),
            'tracking_events' => TrackingEventResource::collection($this->whenLoaded('trackingEvents')),
            'exceptions' => ExceptionResource::collection($this->whenLoaded('exceptions')),
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
