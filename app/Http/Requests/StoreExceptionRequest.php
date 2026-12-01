<?php

namespace App\Http\Requests;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        if (! $shipment instanceof Shipment && $this->filled('shipment_id')) {
            $shipment = Shipment::find($this->input('shipment_id'));
        }

        return $shipment instanceof Shipment
            && ($this->user()?->can('manageExceptions', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'shipment_id' => ['sometimes', 'integer', 'exists:shipments,id'],
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(ExceptionSeverity::class)],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['required', 'date', 'before_or_equal:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'detected_at.before_or_equal' => 'The detection time cannot be in the future.',
        ];
    }
}
