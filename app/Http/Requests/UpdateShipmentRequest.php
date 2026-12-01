<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment
            && ($this->user()?->can('update', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'sometimes', 'required', 'integer',
                Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true),
            ],
            'carrier_id' => [
                'sometimes', 'required', 'integer',
                Rule::exists('carriers', 'id'),
            ],
            'origin_location_id' => ['sometimes', 'required', 'integer', Rule::exists('locations', 'id')],
            'destination_location_id' => ['sometimes', 'required', 'integer', Rule::exists('locations', 'id')],
            'cargo_type' => ['sometimes', 'required', 'string', Rule::in(array_keys(config('cargotrace.cargo_types')))],
            'weight_kg' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:500000'],
            'volume_cbm' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:10000'],
            'expected_departure' => ['sometimes', 'required', 'date'],
            'expected_arrival' => ['sometimes', 'required', 'date'],
            'estimated_arrival' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'items' => ['sometimes', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:190'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'items.*.declared_value_usd' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /**
     * Cross-field checks must work for partial PATCH payloads too, so they
     * compare incoming values with the values already stored on the model.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Shipment|null $shipment */
                $shipment = $this->route('shipment');
                if ($shipment === null) {
                    return;
                }

                $origin = $this->input('origin_location_id', $shipment->origin_location_id);
                $destination = $this->input('destination_location_id', $shipment->destination_location_id);

                if ($origin && $destination && (int) $origin === (int) $destination) {
                    $validator->errors()->add('destination_location_id', 'The destination must differ from the origin location.');
                }

                $departure = $this->input('expected_departure', $shipment->expected_departure?->toDateTimeString());
                $arrival = $this->input('expected_arrival', $shipment->expected_arrival?->toDateTimeString());

                if ($departure && $arrival && strtotime((string) $arrival) <= strtotime((string) $departure)) {
                    $validator->errors()->add('expected_arrival', 'The expected arrival must be after the expected departure.');
                }
            },
        ];
    }
}
