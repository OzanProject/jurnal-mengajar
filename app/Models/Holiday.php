<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holiday extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'date',
        'name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public static function isHoliday(CarbonInterface|string $date, ?int $academicYearId = null): bool
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return static::query()
            ->when($academicYearId !== null, fn ($query) => $query->where('academic_year_id', $academicYearId))
            ->whereDate('date', $dateString)
            ->exists();
    }
}
