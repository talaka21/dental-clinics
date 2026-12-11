<?php

namespace App\Http\Requests\Clinic;

use Illuminate\Foundation\Http\FormRequest;

class StorePerformedProcedureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'uuid'],
            'procedure_id' => ['required', 'uuid'],
            'appointment_id' => ['nullable', 'uuid'],
            'treatment_plan_step_id' => ['nullable', 'uuid'],
            'clinical_note_id' => ['nullable', 'uuid'],
            'tooth_number' => ['nullable', 'string', 'max:10'],
            'surfaces' => ['nullable', 'string', 'max:50'],
            'fee_charged' => ['required', 'numeric', 'min:0'],
            'fee_override_reason' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:in_progress,completed,cancelled'],
        ];
    }
}
