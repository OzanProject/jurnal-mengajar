<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Carbon $date
 * @property ?Carbon $submitted_at
 * @property ?Carbon $verified_at
 */
class ExtracurricularJournal extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'extracurricular_id',
        'coach_id',
        'date',
        'week_number',
        'meeting_number',
        'start_time',
        'end_time',
        'location',
        'topic',
        'learning_objective',
        'activities',
        'evaluation',
        'notes',
        'follow_up',
        'photo_path',
        'total_members_snapshot',
        'status',
        'submitted_at',
        'verified_by',
        'verified_at',
        'principal_note',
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
            'total_members_snapshot' => 'integer',
            'status' => JournalStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Compute next sequential meeting number for an extracurricular in the given academic year.
     */
    public static function nextMeetingNumber(int $academicYearId, int $extracurricularId): int
    {
        $max = (int) static::query()
            ->where('academic_year_id', $academicYearId)
            ->where('extracurricular_id', $extracurricularId)
            ->max('meeting_number');

        if ($max > 0) {
            return $max + 1;
        }

        $count = static::query()
            ->where('academic_year_id', $academicYearId)
            ->where('extracurricular_id', $extracurricularId)
            ->count();

        return $count + 1;
    }

    public function getTimeRangeAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5).'–'.substr((string) $this->end_time, 0, 5);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/'.$this->photo_path) : null;
    }

    /**
     * Compute live attendance summary (H/S/I/A + percentage) using sparse model.
     *
     * @return array{total: int, hadir: int, sakit: int, izin: int, alpa: int, percentage: float}
     */
    public function attendanceSummary(): array
    {
        $attendances = $this->relationLoaded('attendances')
            ? $this->attendances
            : $this->attendances()->get();

        $sakit = 0;
        $izin = 0;
        $alpa = 0;

        foreach ($attendances as $att) {
            /** @var ExtracurricularAttendance $att */
            if ($att->status === AttendanceStatus::Sakit) {
                $sakit++;
            } elseif ($att->status === AttendanceStatus::Izin) {
                $izin++;
            } elseif ($att->status === AttendanceStatus::Alpa) {
                $alpa++;
            }
        }

        $total = max($this->total_members_snapshot, $sakit + $izin + $alpa);
        $hadir = max(0, $total - ($sakit + $izin + $alpa));
        $percentage = $total > 0 ? round(($hadir / $total) * 100, 1) : 100.0;

        return [
            'total' => $total,
            'hadir' => $hadir,
            'sakit' => $sakit,
            'izin' => $izin,
            'alpa' => $alpa,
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
     * @return BelongsTo<Extracurricular, $this>
     */
    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<ExtracurricularAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(ExtracurricularAttendance::class);
    }
}
