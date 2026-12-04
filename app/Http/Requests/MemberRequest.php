<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $membership = $this->route('membership');

        return [
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'personal_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'education' => ['nullable', 'string', 'max:255'],
            'organization_id' => ['required', 'uuid', Rule::exists('organizations', 'id')->where('body', $this->body)],
            'body' => ['required', Rule::in(['IPNU', 'IPPNU'])],
            'member_number' => ['required', 'string', 'max:100', Rule::unique('memberships')->where('body', $this->body)->ignore($membership?->id)],
            'joined_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive', 'alumni'])],
        ];
    }
}
