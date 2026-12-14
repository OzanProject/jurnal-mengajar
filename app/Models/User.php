<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\PhoneNormalizer;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'nip', 'teacher_code', 'email', 'phone', 'coach_institution', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => PhoneNormalizer::normalize($value),
        );
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isKepsek(): bool
    {
        return $this->role === UserRole::Kepsek;
    }

    public function isGuru(): bool
    {
        return $this->role === UserRole::Guru;
    }

    public function isPembina(): bool
    {
        return $this->role === UserRole::Pembina;
    }

    public function isEkskulCoach(): bool
    {
        return in_array($this->role, [UserRole::Guru, UserRole::Pembina], true);
    }

    public function adminlte_desc(): string
    {
        return $this->role?->label() ?? 'Pengguna';
    }

    /**
     * @return HasMany<Classroom, $this>
     */
    public function homeroomClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    /**
     * @return HasMany<TeachingSchedule, $this>
     */
    public function teachingSchedules(): HasMany
    {
        return $this->hasMany(TeachingSchedule::class, 'teacher_id');
    }

    /**
     * @return HasMany<TeachingJournal, $this>
     */
    public function teachingJournals(): HasMany
    {
        return $this->hasMany(TeachingJournal::class, 'teacher_id');
    }

    /**
     * @return HasMany<TeachingJournal, $this>
     */
    public function verifiedJournals(): HasMany
    {
        return $this->hasMany(TeachingJournal::class, 'verified_by');
    }

    /**
     * @return HasMany<DutySchedule, $this>
     */
    public function dutySchedules(): HasMany
    {
        return $this->hasMany(DutySchedule::class, 'teacher_id');
    }

    /**
     * @return BelongsToMany<Extracurricular, $this>
     */
    public function coachedExtracurriculars(): BelongsToMany
    {
        return $this->belongsToMany(Extracurricular::class, 'extracurricular_coaches', 'user_id', 'extracurricular_id')
            ->withPivot('coach_role')
            ->withTimestamps();
    }

    public function getDisplayCodeAttribute(): string
    {
        return $this->teacher_code ?: (string) $this->id;
    }

    /**
     * Deterministic high-contrast badge palette for Roster Matrix cells (like color-coded teacher blocks).
     *
     * @return array{bg: string, text: string, border: string}
     */
    public function matrixColorPalette(): array
    {
        $palettes = [
            ['bg' => '#dc2626', 'text' => '#ffffff', 'border' => '#b91c1c'],
            ['bg' => '#facc15', 'text' => '#1f2937', 'border' => '#eab308'],
            ['bg' => '#4ade80', 'text' => '#14532d', 'border' => '#22c55e'],
            ['bg' => '#16a34a', 'text' => '#ffffff', 'border' => '#15803d'],
            ['bg' => '#06b6d4', 'text' => '#083344', 'border' => '#0891b2'],
            ['bg' => '#f97316', 'text' => '#ffffff', 'border' => '#ea580c'],
            ['bg' => '#a3e635', 'text' => '#1a2e05', 'border' => '#84cc16'],
            ['bg' => '#9ca3af', 'text' => '#111827', 'border' => '#6b7280'],
            ['bg' => '#b45309', 'text' => '#ffffff', 'border' => '#92400e'],
            ['bg' => '#0ea5e9', 'text' => '#ffffff', 'border' => '#0284c7'],
            ['bg' => '#7c3aed', 'text' => '#ffffff', 'border' => '#6d28d9'],
            ['bg' => '#ec4899', 'text' => '#ffffff', 'border' => '#db2777'],
        ];

        $seed = is_numeric($this->teacher_code) ? max(0, ((int) $this->teacher_code) - 1) : $this->id;

        return $palettes[$seed % count($palettes)];
    }
}
