<?php

namespace App\Http\Requests;

use App\Models\TeachingJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var TeachingJournal|null $journal */
        $journal = $this->route('journal');

        return $journal !== null && ($this->user()?->can('update', $journal) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'week_number' => ['nullable', 'integer', 'min:1', 'max:53'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:200'],
            'start_period' => ['required', 'integer', 'min:1', 'max:20'],
            'end_period' => ['required', 'integer', 'gte:start_period', 'max:20'],
            'learning_objective' => ['nullable', 'string', 'max:2000'],
            'topic' => ['required', 'string', 'max:255'],
            'learning_activities' => ['required', 'string', 'max:5000'],
            'evaluation' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'follow_up' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'submit_action' => ['required', Rule::in(['draft', 'submitted'])],
            'attendances' => ['nullable', 'array'],
            'attendances.*' => ['nullable', Rule::in(['H', 'S', 'I', 'A'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'week_number' => 'Minggu Ke-',
            'meeting_number' => 'Pertemuan Ke-',
            'start_period' => 'Jam Mulai',
            'end_period' => 'Jam Selesai',
            'topic' => 'Materi Pokok',
            'learning_activities' => 'Kegiatan Pembelajaran',
            'photo' => 'Foto Dokumentasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'end_period.gte' => 'Jam Selesai (jam pelajaran terakhir) tidak boleh lebih kecil dari Jam Mulai (minimal jam ke-:value).',
        ];
    }
}
