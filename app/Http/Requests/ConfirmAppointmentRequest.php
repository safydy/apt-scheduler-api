<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for confirming an appointment.
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
