<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeachingSchedule extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    public const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'teacher_id',
        'subject_id',
        'classroom_id',
        'day_of_week',
        'start_period',
        'end_period',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'start_period' => 'integer',
            'end_period' => 'integer',
        ];
    }

    public function getDayNameAttribute(): string
    {
        return self::DAY_NAMES[$this->day_of_week] ?? '-';
    }

    public function getPeriodRangeAttribute(): string
    {
        if ($this->start_period === $this->end_period) {
            return "Jam ke-{$this->start_period}";
        }

        return "Jam ke-{$this->start_period} s.d. {$this->end_period}";
    }

    public function getPeriodsCountAttribute(): int
    {
        return max(1, ($this->end_period - $this->start_period) + 1);
    }

    public function getMatrixCodeAttribute(): string
    {
        $subjectCode = $this->subject?->code ?? '?';
        $teacherCode = $this->teacher?->display_code ?? '?';

        return "{$subjectCode}-{$teacherCode}";
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return HasMany<TeachingJournal, $this>
     */
    public function journals(): HasMany
    {
        return $this->hasMany(TeachingJournal::class, 'schedule_id');
    }
}
