<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAvailabilityRequest extends FormRequest
{
    /**
     * Authorize the request.
     * In a real app, use Policy to check if authenticated user is the provider.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for provider availability submission.
     */
    public function rules(): array
    {
        return [
            'provider_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'The date must be today or in the future.',
            'end_time.after' => 'The end time must be after the start time.',
        ];
    }
}
