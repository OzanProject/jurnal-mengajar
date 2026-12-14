<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DutySchedule;
use App\Models\LessonPeriod;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Support\Collection;

class ScheduleMatrixService
{
    /**
     * Build a complete block-schedule roster matrix + teacher JP workload + duty roster for an academic year.
     *
     * @return array{
     *     classrooms: Collection<int, Classroom>,
     *     days: array<int, array{
     *         day_number: int,
     *         day_name: string,
     *         periods: list<int>,
     *         time_ranges: array<int, string>,
     *         breaks_after: array<int, array{time_range: string, minutes: int, label: string}>,
     *         row_count: int
     *     }>,
     *     cells: array<int, array<int, array<int, TeachingSchedule>>>,
     *     teacher_loads: Collection<int, array{teacher: User, code: string, total_jp: int}>,
     *     grand_total_jp: int,
     *     subjects: Collection<int, Subject>,
     *     duty_by_day: Collection<int, Collection<int, DutySchedule>>
     * }
     */
    public function build(AcademicYear $academicYear): array
    {
        $classrooms = Classroom::query()
            ->with('homeroomTeacher')
            ->where('academic_year_id', $academicYear->id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $schedules = TeachingSchedule::query()
            ->with(['teacher', 'subject', 'classroom'])
            ->where('academic_year_id', $academicYear->id)
            ->orderBy('day_of_week')
            ->orderBy('start_period')
            ->get();

        $grid = $this->buildGrid($schedules);
        $loads = $this->buildTeacherLoads($schedules);

        $subjects = Subject::query()->orderBy('code')->get();
        $dutyByDay = DutySchedule::query()
            ->with('teacher')
            ->where('academic_year_id', $academicYear->id)
            ->orderBy('day_of_week')
            ->get()
            ->groupBy('day_of_week');

        return [
            'classrooms' => $classrooms,
            'days' => $grid['days'],
            'cells' => $grid['cells'],
            'teacher_loads' => $loads['teacher_loads'],
            'grand_total_jp' => $loads['grand_total_jp'],
            'subjects' => $subjects,
            'duty_by_day' => $dutyByDay,
        ];
    }

    /**
     * @param  iterable<int, mixed>  $schedules
     * @return array{
     *     days: array<int, array{
     *         day_number: int,
     *         day_name: string,
     *         periods: list<int>,
     *         time_ranges: array<int, string>,
     *         breaks_after: array<int, array{time_range: string, minutes: int, label: string}>,
     *         row_count: int
     *     }>,
     *     cells: array<int, array<int, array<int, TeachingSchedule>>>
     * }
     */
    protected function buildGrid(iterable $schedules): array
    {
        /** @var array<int, LessonPeriod> $periodMap */
        $periodMap = [];
        $maxPeriodKey = 0;

        foreach (LessonPeriod::query()->orderBy('period_number')->get() as $period) {
            /** @var LessonPeriod $period */
            $periodMap[$period->period_number] = $period;
            $maxPeriodKey = max($maxPeriodKey, $period->period_number);
        }

        /** @var array<int, array<int, array<int, TeachingSchedule>>> $cells */
        $cells = [];
        /** @var array<int, int> $maxPeriodPerDay */
        $maxPeriodPerDay = [];

        foreach ($schedules as $schedule) {
            /** @var TeachingSchedule $schedule */
            $day = $schedule->day_of_week;
            $maxPeriodPerDay[$day] = max($maxPeriodPerDay[$day] ?? 0, $schedule->end_period);

            for ($p = $schedule->start_period; $p <= $schedule->end_period; $p++) {
                $cells[$day][$p][$schedule->classroom_id] = $schedule;
            }
        }

        $activeDays = [1, 2, 3, 4, 5];
        if (isset($maxPeriodPerDay[6])) {
            $activeDays[] = 6;
        }

        $defaultMaxPeriod = max(1, $maxPeriodKey > 0 ? $maxPeriodKey : 8);
        $days = [];

        foreach ($activeDays as $dayNum) {
            $dayMax = $maxPeriodPerDay[$dayNum] ?? min(8, $defaultMaxPeriod);
            $periodNumbers = range(1, max(1, $dayMax));
            $timeRanges = [];
            $breaksAfter = [];
            $breakIndex = 0;

            foreach ($periodNumbers as $idx => $pNum) {
                $periodObj = $periodMap[$pNum] ?? null;
                $timeRanges[$pNum] = $periodObj !== null ? $periodObj->timeRangeForDay($dayNum) : '-';

                $nextNum = $periodNumbers[$idx + 1] ?? null;
                if ($periodObj !== null && $nextNum !== null && isset($periodMap[$nextNum])) {
                    $curEnd = substr($periodObj->effectiveEndTime($dayNum), 0, 5);
                    $nextStart = substr($periodMap[$nextNum]->effectiveStartTime($dayNum), 0, 5);
                    $gapMinutes = $this->diffMinutes($curEnd, $nextStart);

                    if ($gapMinutes >= 5) {
                        $breakIndex++;
                        $label = $gapMinutes >= 30
                            ? 'ISTIRAHAT / ISHOMA'
                            : ($breakIndex === 1 ? 'ISTIRAHAT 1' : "ISTIRAHAT {$breakIndex}");

                        $breaksAfter[$pNum] = [
                            'time_range' => "{$curEnd} - {$nextStart}",
                            'minutes' => $gapMinutes,
                            'label' => $label,
                        ];
                    }
                }
            }

            $days[$dayNum] = [
                'day_number' => $dayNum,
                'day_name' => TeachingSchedule::DAY_NAMES[$dayNum] ?? '-',
                'periods' => $periodNumbers,
                'time_ranges' => $timeRanges,
                'breaks_after' => $breaksAfter,
                'row_count' => count($periodNumbers) + count($breaksAfter),
            ];
        }

        return [
            'days' => $days,
            'cells' => $cells,
        ];
    }

    protected function diffMinutes(string $startHm, string $endHm): int
    {
        if (preg_match('/^(\d{2}):(\d{2})$/', $startHm, $a) !== 1 || preg_match('/^(\d{2}):(\d{2})$/', $endHm, $b) !== 1) {
            return 0;
        }

        $startTotal = ((int) $a[1] * 60) + (int) $a[2];
        $endTotal = ((int) $b[1] * 60) + (int) $b[2];

        return $endTotal - $startTotal;
    }

    /**
     * @param  iterable<int, mixed>  $schedules
     * @return array{
     *     teacher_loads: Collection<int, array{teacher: User, code: string, total_jp: int}>,
     *     grand_total_jp: int
     * }
     */
    protected function buildTeacherLoads(iterable $schedules): array
    {
        /** @var array<int, int> $jpMap */
        $jpMap = [];
        foreach ($schedules as $schedule) {
            /** @var TeachingSchedule $schedule */
            $jpMap[$schedule->teacher_id] = ($jpMap[$schedule->teacher_id] ?? 0) + $schedule->periods_count;
        }

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN teacher_code IS NULL OR teacher_code = '' THEN 1 ELSE 0 END")
            ->orderByRaw('LENGTH(teacher_code)')
            ->orderBy('teacher_code')
            ->orderBy('name')
            ->get();

        $rows = [];
        $grandTotalJp = 0;

        foreach ($teachers as $teacher) {
            /** @var User $teacher */
            $totalJp = $jpMap[$teacher->id] ?? 0;
            $grandTotalJp += $totalJp;

            $rows[] = [
                'teacher' => $teacher,
                'code' => $teacher->display_code,
                'total_jp' => $totalJp,
            ];
        }

        return [
            'teacher_loads' => collect($rows),
            'grand_total_jp' => $grandTotalJp,
        ];
    }
}
