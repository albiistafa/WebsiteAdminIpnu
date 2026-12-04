<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LetterSignerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'person_id' => ['required', 'uuid', Rule::exists('people', 'id')],
            'position' => ['required', 'string', 'max:100'],
            'signing_order' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }
}
