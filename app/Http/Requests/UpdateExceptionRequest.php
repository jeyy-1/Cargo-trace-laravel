<?php

namespace App\Http\Requests;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exception = $this->route('exception');

        return $exception instanceof ShipmentException
            && ($this->user()?->can('update', $exception) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ExceptionStatus::class)],
            'severity' => ['sometimes', Rule::enum(ExceptionSeverity::class)],
            'resolution_notes' => ['nullable', 'string', 'max:2000', 'required_if:status,RESOLVED'],
        ];
    }

    public function messages(): array
    {
        return [
            'resolution_notes.required_if' => 'Resolution notes are required when resolving an exception.',
        ];
    }
}
