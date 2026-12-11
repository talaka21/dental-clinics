<?php

namespace App\Http\Requests\Clinic;

use Illuminate\Foundation\Http\FormRequest;

class UploadVoiceNoteRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:mp3,wav,m4a,ogg,webm', 'max:20480'], // 20MB
        ];
    }
}
