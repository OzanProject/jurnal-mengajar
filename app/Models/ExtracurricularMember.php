<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ?Carbon $joined_at
 */
class ExtracurricularMember extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'extracurricular_id',
        'student_id',
        'role_title',
        'joined_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Order extracurricular members by structural officer hierarchy (Ketua/Pratama first, Anggota last),
     * then alphabetically by student name.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrderByHierarchy(Builder $query): Builder
    {
        return $query
            ->orderByRaw("
                CASE
                    WHEN LOWER(role_title) LIKE '%wakil%' THEN 2
                    WHEN LOWER(role_title) LIKE '%ketua%' OR LOWER(role_title) LIKE '%pratama%' THEN 1
                    WHEN LOWER(role_title) LIKE '%sekretaris%' THEN 3
                    WHEN LOWER(role_title) LIKE '%bendahara%' THEN 4
                    WHEN LOWER(role_title) LIKE '%kapten%' THEN 5
                    WHEN LOWER(role_title) LIKE '%koordinator%' THEN 6
                    WHEN LOWER(role_title) = 'anggota' THEN 99
                    ELSE 50
                END ASC
            ")
            ->orderByRaw('(SELECT name FROM students WHERE students.id = extracurricular_members.student_id) ASC');
    }

    /**
     * @return BelongsTo<Extracurricular, $this>
     */
    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
