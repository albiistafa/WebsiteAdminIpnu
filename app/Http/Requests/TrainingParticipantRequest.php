<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainingParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'person_id' => ['required', 'uuid', Rule::exists('people', 'id')],
            'participant_role' => ['required', Rule::in(['participant', 'instructor', 'committee'])],
            'attendance_status' => ['required', Rule::in(['registered', 'present', 'absent'])],
            'graduation_status' => ['required', Rule::in(['pending', 'passed', 'failed'])],
            'certificate_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
