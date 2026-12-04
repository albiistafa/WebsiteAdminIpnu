<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'uuid', Rule::exists('organizations', 'id')],
            'body' => ['required', Rule::in(['IPNU', 'IPPNU', 'BERSAMA'])],
            'level' => ['required', Rule::in(['PC', 'PAC', 'PR', 'PK'])],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
