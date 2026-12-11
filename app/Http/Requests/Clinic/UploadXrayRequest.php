<?php

namespace App\Http\Requests\Clinic;

use Illuminate\Foundation\Http\FormRequest;

class UploadXrayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'uuid'],
            'appointment_id' => ['nullable', 'uuid'],
            'clinical_note_id' => ['nullable', 'uuid'],
            'xray_type' => ['required', 'string', 'max:30'], // periapical, bitewing, panoramic, cbct
            'captured_at' => ['nullable', 'date'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,dcm', 'max:20480'], // 20MB
        ];
    }
}
