<?php

namespace App\Models;

use App\Enums\ExtracurricularCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Extracurricular extends Model
{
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
        7 => 'Minggu',
    ];

    /**
     * Ordered strictly by organizational hierarchy (top officer first, Anggota last).
     *
     * @var list<string>
     */
    public const ROLE_TITLES = [
        'Ketua / Pratama',
        'Wakil Ketua',
        'Sekretaris',
        'Bendahara',
        'Kapten Tim',
        'Koordinator Latihan',
        'Anggota',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'code',
        'name',
        'category',
        'coach_id',
        'external_coach_name',
        'schedule_day',
        'start_time',
        'end_time',
        'location',
        'description',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ExtracurricularCategory::class,
            'schedule_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getScheduleDayNameAttribute(): ?string
    {
        return $this->schedule_day ? (self::DAY_NAMES[$this->schedule_day] ?? null) : null;
    }

    public function getScheduleSummaryAttribute(): string
    {
        $parts = [];
        if ($this->schedule_day_name) {
            $parts[] = $this->schedule_day_name;
        }
        if ($this->start_time && $this->end_time) {
            $parts[] = substr((string) $this->start_time, 0, 5).'–'.substr((string) $this->end_time, 0, 5).' '.config('app.timezone_label', 'WIB');
        }

        return $parts !== [] ? implode(', ', $parts) : 'Fleksibel';
    }

    public function getCoachDisplayNameAttribute(): string
    {
        $names = [];
        $coaches = $this->relationLoaded('coaches') ? $this->coaches : $this->coaches()->get();

        foreach ($coaches as $coach) {
            /** @var User $coach */
            $names[$coach->id] = $coach->name;
        }

        if ($this->coach?->name && ! isset($names[$this->coach->id])) {
            $names[$this->coach->id] = $this->coach->name;
        }

        $displayList = array_values($names);

        if ($this->external_coach_name) {
            $displayList[] = $this->external_coach_name.' (Pelatih)';
        }

        return $displayList !== [] ? implode(', ', $displayList) : '-';
    }

    public function isCoachedBy(User $user): bool
    {
        if ($this->coach_id === $user->id) {
            return true;
        }

        if ($this->relationLoaded('coaches')) {
            return $this->coaches->contains('id', $user->id);
        }

        return $this->coaches()->where('users.id', $user->id)->exists();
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
    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function coaches(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'extracurricular_coaches', 'extracurricular_id', 'user_id')
            ->withPivot('coach_role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<ExtracurricularMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ExtracurricularMember::class);
    }

    /**
     * @return HasMany<ExtracurricularMember, $this>
     */
    public function activeMembers(): HasMany
    {
        return $this->hasMany(ExtracurricularMember::class)->where('is_active', true);
    }

    /**
     * @return HasMany<ExtracurricularJournal, $this>
     */
    public function journals(): HasMany
    {
        return $this->hasMany(ExtracurricularJournal::class);
    }
}
