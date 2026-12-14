<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtracurricularAttendance extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'extracurricular_journal_id',
        'student_id',
        'status',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ExtracurricularJournal, $this>
     */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(ExtracurricularJournal::class, 'extracurricular_journal_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
