<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment
            && ($this->user()?->can('addTracking', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'event_time' => ['required', 'date', 'before_or_equal:now'],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'location_name' => ['nullable', 'string', 'max:190', 'required_without:location_id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:2000'],
            'estimated_arrival' => ['nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->filled('estimated_arrival') && $this->filled('event_time')
                    && strtotime((string) $this->input('estimated_arrival')) < strtotime((string) $this->input('event_time'))) {
                    $validator->errors()->add('estimated_arrival', 'The estimated arrival cannot be earlier than the event time.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'location_name.required_without' => 'Choose a location or enter a location name.',
            'event_time.before_or_equal' => 'Tracking events cannot be recorded in the future.',
        ];
    }
}
