<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Kepsek;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['verify', 'revision'])],
            'principal_note' => ['required_if:action,revision', 'nullable', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'principal_note.required_if' => 'Catatan supervisi wajib diisi saat meminta revisi jurnal.',
        ];
    }
}
