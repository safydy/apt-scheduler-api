<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReserveAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for reserving an appointment.
     */
    public function rules(): array
    {
        return [
            'provider_id' => ['required', 'integer', 'min:1'],
            'client_id' => ['required', 'integer', 'min:1'],
            'start_time' => ['required', 'date', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_time.after' => 'The appointment time must be in the future.',
        ];
    }
}
