<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ShipmentException */
class ExceptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'severity' => $this->severity->value,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'description' => $this->description,
            'detected_at' => $this->detected_at->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'resolution_hours' => $this->resolutionHours(),
            'resolution_notes' => $this->resolution_notes,
            'reported_by' => $this->whenLoaded('reporter', fn () => $this->reporter?->name),
            'resolved_by' => $this->whenLoaded('resolver', fn () => $this->resolver?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
