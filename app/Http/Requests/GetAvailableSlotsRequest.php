<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetAvailableSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for fetching available slots.
     */
    public function rules(): array
    {
        return [
            'provider_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date'],
        ];
    }

    /**
     * Get validated data from query parameters.
     */
    public function validatedQuery(): array
    {
        return $this->validated();
    }
}
