<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Shipment::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true),
            ],
            'carrier_id' => [
                'required', 'integer',
                Rule::exists('carriers', 'id')->where('is_active', true),
            ],
            'origin_location_id' => ['required', 'integer', Rule::exists('locations', 'id'), 'different:destination_location_id'],
            'destination_location_id' => ['required', 'integer', Rule::exists('locations', 'id')],
            'cargo_type' => ['required', 'string', Rule::in(array_keys(config('cargotrace.cargo_types')))],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'max:500000'],
            'volume_cbm' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date', 'after_or_equal:expected_departure'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:190'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'items.*.declared_value_usd' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'destination_location_id.different' => 'The destination must differ from the origin location.',
            'expected_arrival.after' => 'The expected arrival must be after the expected departure.',
            'items.required' => 'Add at least one cargo item.',
        ];
    }
}
