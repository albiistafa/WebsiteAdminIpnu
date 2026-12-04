<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'organization_id' => ['required', 'uuid', Rule::exists('organizations', 'id')],
            'category' => ['required', Rule::in(['SP', 'SK', 'product_law', 'certificate', 'training_report', 'training_proposal', 'letter', 'other'])],
            'title' => ['required', 'string', 'max:255'],
            'document_number' => ['nullable', 'string', 'max:150'],
            'issued_at' => ['nullable', 'date'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'version' => ['nullable', 'string', 'max:30'],
            'access_level' => ['required', Rule::in(['organization', 'pc', 'private'])],
            'file' => ['required', ...self::pdfRules()],
        ];
    }

    public static function pdfRules(): array
    {
        return [File::types(['pdf'])->max(10 * 1024), function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $value instanceof UploadedFile || ! $value->isValid()) {
                return;
            }
            $name = $value->getClientOriginalName();
            $contents = file_get_contents($value->getRealPath());
            if ($contents === false) {
                $fail('File PDF belum dapat dibaca. Pilih file lain dan coba lagi.');

                return;
            }
            $eof = strrpos($contents, '%%EOF');
            if (basename($name) !== $name || substr_count($name, '.') !== 1 || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf') {
                $fail('Nama file PDF tidak valid atau memakai ekstensi ganda.');
            } elseif (! str_starts_with($contents, '%PDF-') || $eof === false || trim(substr($contents, $eof + 5)) !== '') {
                $fail('Struktur file PDF tidak valid.');
            }
        }];
    }

    public function messages(): array
    {
        return ['file.required' => 'Pilih file PDF yang ingin diunggah.'];
    }
}
