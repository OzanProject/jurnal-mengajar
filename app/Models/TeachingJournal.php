<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $date
 * @property Carbon|null $submitted_at
 * @property Carbon|null $verified_at
 */
class TeachingJournal extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'schedule_id',
        'teacher_id',
        'subject_id',
        'classroom_id',
        'date',
        'week_number',
        'meeting_number',
        'start_period',
        'end_period',
        'learning_objective',
        'topic',
        'learning_activities',
        'evaluation',
        'notes',
        'follow_up',
        'photo_path',
        'total_students_snapshot',
        'is_substitute',
        'status',
        'submitted_at',
        'principal_note',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'week_number' => 'integer',
            'meeting_number' => 'integer',
            'start_period' => 'integer',
            'end_period' => 'integer',
            'total_students_snapshot' => 'integer',
            'is_substitute' => 'boolean',
            'status' => JournalStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function getPeriodRangeAttribute(): string
    {
        if ($this->start_period === $this->end_period) {
            return "Jam ke-{$this->start_period}";
        }

        return "Jam ke-{$this->start_period} s.d. {$this->end_period}";
    }

    /**
     * Sparse attendance calculation: Total Hadir = Total Siswa Snapshot - (S + I + A).
     */
    public function getPresentCountAttribute(): int
    {
        $absentCount = $this->relationLoaded('attendances')
            ? $this->attendances->count()
            : $this->attendances()->count();

        $totalStudents = $this->total_students_snapshot > 0
            ? $this->total_students_snapshot
            : ($this->classroom?->activeStudents()->count() ?? 0);

        return max(0, $totalStudents - $absentCount);
    }

    /**
     * Suggest the next meeting number for a given classroom + subject within an academic year.
     */
    public static function nextMeetingNumber(int $academicYearId, int $classroomId, int $subjectId): int
    {
        $maxMeeting = (int) static::query()
            ->where('academic_year_id', $academicYearId)
            ->where('classroom_id', $classroomId)
            ->where('subject_id', $subjectId)
            ->max('meeting_number');

        if ($maxMeeting > 0) {
            return $maxMeeting + 1;
        }

        $existingCount = static::query()
            ->where('academic_year_id', $academicYearId)
            ->where('classroom_id', $classroomId)
            ->where('subject_id', $subjectId)
            ->count();

        return $existingCount + 1;
    }

    /**
     * @return array{hadir: int, sakit: int, izin: int, alpa: int, total: int, percentage: float}
     */
    public function attendanceSummary(): array
    {
        $attendances = $this->relationLoaded('attendances')
            ? $this->attendances
            : $this->attendances()->get();

        $sakit = $attendances->where('status', AttendanceStatus::Sakit)->count();
        $izin = $attendances->where('status', AttendanceStatus::Izin)->count();
        $alpa = $attendances->where('status', AttendanceStatus::Alpa)->count();
        $total = $this->total_students_snapshot > 0
            ? $this->total_students_snapshot
            : ($this->classroom?->activeStudents()->count() ?? 0);
        $hadir = max(0, $total - ($sakit + $izin + $alpa));
        $percentage = $total > 0 ? round(($hadir / $total) * 100, 1) : 100.0;

        return [
            'hadir' => $hadir,
            'sakit' => $sakit,
            'izin' => $izin,
            'alpa' => $alpa,
            'total' => $total,
            'percentage' => $percentage,
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<TeachingSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TeachingSchedule::class, 'schedule_id');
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
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<JournalAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(JournalAttendance::class);
    }
}
