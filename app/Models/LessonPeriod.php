<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonPeriod extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'period_number',
        'start_time',
        'end_time',
        'friday_start_time',
        'friday_end_time',
        'label',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
        ];
    }

    public function effectiveStartTime(?int $dayOfWeek = null): string
    {
        if ($dayOfWeek === 5 && $this->friday_start_time) {
            return (string) $this->friday_start_time;
        }

        return (string) $this->start_time;
    }

    public function effectiveEndTime(?int $dayOfWeek = null): string
    {
        if ($dayOfWeek === 5 && $this->friday_end_time) {
            return (string) $this->friday_end_time;
        }

        return (string) $this->end_time;
    }

    public function timeRangeForDay(?int $dayOfWeek = null): string
    {
        return substr($this->effectiveStartTime($dayOfWeek), 0, 5).' - '.substr($this->effectiveEndTime($dayOfWeek), 0, 5);
    }

    public function getTimeRangeAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5).' - '.substr((string) $this->end_time, 0, 5);
    }

    public function getFridayTimeRangeAttribute(): ?string
    {
        if (! $this->friday_start_time || ! $this->friday_end_time) {
            return null;
        }

        return substr((string) $this->friday_start_time, 0, 5).' - '.substr((string) $this->friday_end_time, 0, 5);
    }
}
