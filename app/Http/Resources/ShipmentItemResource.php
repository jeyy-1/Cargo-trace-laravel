<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ShipmentItem */
class ShipmentItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'weight_kg' => $this->weight_kg !== null ? (float) $this->weight_kg : null,
            'declared_value_usd' => $this->declared_value_usd !== null ? (float) $this->declared_value_usd : null,
        ];
    }
}
