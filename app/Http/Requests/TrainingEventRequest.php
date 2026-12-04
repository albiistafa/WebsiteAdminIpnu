<?php

namespace App\Http\Requests;

use App\Models\Organization;
use App\Models\TrainingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TrainingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'organization_id' => ['required', 'uuid', Rule::exists('organizations', 'id')],
            'training_type_id' => ['required', 'uuid', Rule::exists('training_types', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'location' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $organization = Organization::find($this->organization_id);
            $type = TrainingType::find($this->training_type_id);
            if (! $organization || ! $type) {
                return;
            }

            $levels = ['PR' => 1, 'PK' => 1, 'PAC' => 2, 'PC' => 3];
            if ($type->body !== $organization->body) {
                $validator->errors()->add('training_type_id', 'Jenis kaderisasi harus sesuai dengan badan penyelenggara.');
            } elseif (($levels[$organization->level] ?? 0) < ($levels[$type->minimum_organizer_level] ?? 0)) {
                $validator->errors()->add('training_type_id', 'Tingkat organisasi belum memenuhi syarat untuk jenis kaderisasi ini.');
            }
        }];
    }
}
