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
}
