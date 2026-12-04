<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $letter = $this->route('letter');

        return [
            'organization_id' => ['required', 'uuid', Rule::exists('organizations', 'id')->where('body', $this->body)],
            'period_id' => ['nullable', 'uuid', Rule::exists('organization_periods', 'id')->where('organization_id', $this->organization_id)],
            'recipient_organization_id' => ['nullable', 'uuid', 'different:organization_id', Rule::prohibitedIf($this->direction !== 'outgoing'), Rule::exists('organizations', 'id')->whereNull('deleted_at')],
            'body' => ['required', Rule::in(['IPNU', 'IPPNU', 'BERSAMA'])],
            'direction' => ['required', Rule::in(['incoming', 'outgoing'])],
            'letter_type' => ['required', 'string', 'max:50'],
            'letter_number' => ['required', 'string', 'max:150', Rule::unique('letters')->where('organization_id', $this->organization_id)->ignore($letter?->id)],
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date'],
            'sender_name' => ['required', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'max:20000'],
            'file' => ['nullable', ...DocumentRequest::pdfRules()],
            'status' => ['required', Rule::in(['draft', 'final', 'cancelled'])],
        ];
    }

    public function messages(): array
    {
        return [
            'organization_id.exists' => 'Organisasi pengirim tidak sesuai dengan badan yang dipilih.',
            'period_id.exists' => 'Periode kepengurusan harus milik organisasi pengirim. Pilih periode lain atau kosongkan.',
            'recipient_organization_id.exists' => 'Organisasi tujuan tidak ditemukan.',
            'recipient_organization_id.different' => 'Organisasi tujuan harus berbeda dari organisasi pengirim.',
            'recipient_organization_id.prohibited' => 'Pilih Surat keluar untuk mengirim ke organisasi lain.',
        ];
    }
}
