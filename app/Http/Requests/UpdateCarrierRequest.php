<?php

namespace App\Http\Requests;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $carrier = $this->route('carrier');

        return $carrier instanceof Carrier
            && ($this->user()?->can('update', $carrier) ?? false);
    }

    public function rules(): array
    {
        $carrierId = $this->route('carrier')?->id;

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('carriers', 'name')->ignore($carrierId)],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('carriers', 'code')->ignore($carrierId)],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
