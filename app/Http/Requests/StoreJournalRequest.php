<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\TeachingJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Guru;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'schedule_id' => ['nullable', 'exists:teaching_schedules,id'],
            'classroom_id' => ['required_without:schedule_id', 'nullable', 'exists:classrooms,id'],
            'subject_id' => ['required_without:schedule_id', 'nullable', 'exists:subjects,id'],
            'date' => ['required', 'date'],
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
            'is_substitute' => ['nullable', 'boolean'],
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
            'classroom_id' => 'Kelas / Rombel',
            'subject_id' => 'Mata Pelajaran',
            'date' => 'Hari / Tanggal',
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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $scheduleId = $this->input('schedule_id');
                $date = $this->input('date');

                if ($scheduleId) {
                    $duplicate = TeachingJournal::query()
                        ->where('schedule_id', $scheduleId)
                        ->whereDate('date', $date)
                        ->exists();

                    if ($duplicate) {
                        $validator->errors()->add('schedule_id', 'Jurnal untuk jadwal dan tanggal ini sudah pernah diisi.');
                    }
                } elseif ($this->input('classroom_id')) {
                    $overlap = TeachingJournal::query()
                        ->where('classroom_id', $this->input('classroom_id'))
                        ->whereDate('date', $date)
                        ->where('start_period', '<=', (int) $this->input('end_period'))
                        ->where('end_period', '>=', (int) $this->input('start_period'))
                        ->exists();

                    if ($overlap) {
                        $validator->errors()->add('start_period', 'Sudah ada jurnal yang mengisi kelas dan rentang jam pelajaran ini pada tanggal tersebut.');
                    }
                }
            },
        ];
    }
}
