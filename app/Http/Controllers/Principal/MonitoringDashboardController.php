<?php

namespace App\Http\Controllers\Principal;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\DutySchedule;
use App\Models\Holiday;
use App\Models\JournalAttendance;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MonitoringDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active();
        $dateInput = (string) $request->query('date', now()->toDateString());
        $selectedDate = Carbon::parse($dateInput);
        $dayOfWeek = $selectedDate->dayOfWeekIso;
        $isHoliday = Holiday::isHoliday($selectedDate, $activeYear?->id);

        $daily = $this->buildDailyMonitoringData($activeYear, $selectedDate, $dayOfWeek);

        $chartScope = (string) $request->query('chart_scope', 'month');
        $chartMonth = (string) $request->query('chart_month', now()->format('Y-m'));
        $chartData = $this->buildTeacherComplianceChart($activeYear, $chartScope, $chartMonth);

        $pendingVerificationCount = TeachingJournal::query()
            ->where('status', JournalStatus::Submitted)
            ->count();

        $todayDutyOfficers = DutySchedule::query()
            ->with('teacher')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->where('day_of_week', $dayOfWeek)
            ->get();

        return view('principal.dashboard', [
            'activeYear' => $activeYear,
            'selectedDate' => $selectedDate,
            'isHoliday' => $isHoliday,
            'totalSchedules' => $daily['total_schedules'],
            'filledCount' => $daily['filled_count'],
            'unfilledCount' => $daily['unfilled_count'],
            'completionPercent' => $daily['completion_percent'],
            'monitoringRows' => $daily['monitoring_rows'],
            'substituteUnboundJournals' => $daily['substitute_unbound_journals'],
            'attendanceStats' => $daily['attendance_stats'],
            'pendingVerificationCount' => $pendingVerificationCount,
            'todayDutyOfficers' => $todayDutyOfficers,
            'chartScope' => $chartScope,
            'chartMonth' => $chartMonth,
            'chartData' => $chartData,
        ]);
    }

    /**
     * @return array{
     *     total_schedules: int,
     *     filled_count: int,
     *     unfilled_count: int,
     *     completion_percent: float,
     *     monitoring_rows: Collection<int, array{schedule: TeachingSchedule, journal: ?TeachingJournal, is_filled: bool, is_draft: bool, is_revision: bool}>,
     *     substitute_unbound_journals: Collection<int, TeachingJournal>,
     *     attendance_stats: array{S: int, I: int, A: int}
     * }
     */
    protected function buildDailyMonitoringData(?AcademicYear $activeYear, Carbon $selectedDate, int $dayOfWeek): array
    {
        $schedules = TeachingSchedule::query()
            ->with(['teacher', 'subject', 'classroom'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->where('day_of_week', $dayOfWeek)
            ->orderBy('start_period')
            ->orderBy('classroom_id')
            ->get();

        $journalsToday = TeachingJournal::query()
            ->with(['teacher', 'subject', 'classroom', 'attendances'])
            ->whereDate('date', $selectedDate->toDateString())
            ->get();

        $journalsBySchedule = $journalsToday->whereNotNull('schedule_id')->keyBy('schedule_id');
        $substituteUnboundJournals = $journalsToday->whereNull('schedule_id')->values();

        $rows = [];
        $filledCount = 0;

        foreach ($schedules as $schedule) {
            /** @var TeachingSchedule $schedule */
            /** @var TeachingJournal|null $journal */
            $journal = $journalsBySchedule->get($schedule->id);
            $isFilled = $journal !== null
                && in_array($journal->status, [JournalStatus::Submitted, JournalStatus::Verified], true);

            if ($isFilled) {
                $filledCount++;
            }

            $rows[] = [
                'schedule' => $schedule,
                'journal' => $journal,
                'is_filled' => $isFilled,
                'is_draft' => $journal?->status === JournalStatus::Draft,
                'is_revision' => $journal?->status === JournalStatus::Revision,
            ];
        }

        $totalSchedules = $schedules->count();
        $unfilledCount = max(0, $totalSchedules - $filledCount);
        $completionPercent = $totalSchedules > 0 ? round(($filledCount / $totalSchedules) * 100, 1) : 0.0;

        $todayJournalIds = $journalsToday->pluck('id');
        $attendanceStats = [
            'S' => JournalAttendance::query()->whereIn('teaching_journal_id', $todayJournalIds)->where('status', AttendanceStatus::Sakit)->count(),
            'I' => JournalAttendance::query()->whereIn('teaching_journal_id', $todayJournalIds)->where('status', AttendanceStatus::Izin)->count(),
            'A' => JournalAttendance::query()->whereIn('teaching_journal_id', $todayJournalIds)->where('status', AttendanceStatus::Alpa)->count(),
        ];

        return [
            'total_schedules' => $totalSchedules,
            'filled_count' => $filledCount,
            'unfilled_count' => $unfilledCount,
            'completion_percent' => $completionPercent,
            'monitoring_rows' => collect($rows),
            'substitute_unbound_journals' => $substituteUnboundJournals,
            'attendance_stats' => $attendanceStats,
        ];
    }

    /**
     * @return array{labels: list<string>, percentages: list<float>, filled: list<int>, expected: list<int>}
     */
    protected function buildTeacherComplianceChart(?AcademicYear $activeYear, string $scope, string $chartMonth): array
    {
        if (! $activeYear) {
            return ['labels' => [], 'percentages' => [], 'filled' => [], 'expected' => []];
        }

        if ($scope === 'semester') {
            $startDate = now()->copy()->subMonths(5)->startOfMonth();
            $endDate = now()->copy()->endOfDay();
        } else {
            $parsedMonth = preg_match('/^\d{4}-\d{2}$/', $chartMonth) === 1
                ? Carbon::createFromFormat('Y-m', $chartMonth)
                : now();
            $startDate = $parsedMonth->copy()->startOfMonth();
            $endDate = $parsedMonth->copy()->endOfMonth()->min(now()->endOfDay());
        }

        $holidays = Holiday::query()
            ->where('academic_year_id', $activeYear->id)
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('date')
            ->map(fn ($d): string => Carbon::parse($d)->toDateString())
            ->flip();

        $dayCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0];
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            $dow = $cursor->dayOfWeekIso;
            if ($dow <= 6 && ! $holidays->has($cursor->toDateString())) {
                $dayCounts[$dow]++;
            }
            $cursor->addDay();
        }

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $schedulesByTeacher = TeachingSchedule::query()
            ->where('academic_year_id', $activeYear->id)
            ->get()
            ->groupBy('teacher_id');

        $filledCountsByTeacher = TeachingJournal::query()
            ->where('academic_year_id', $activeYear->id)
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('status', [JournalStatus::Submitted->value, JournalStatus::Verified->value])
            ->selectRaw('teacher_id, COUNT(*) as total')
            ->groupBy('teacher_id')
            ->pluck('total', 'teacher_id');

        $labels = [];
        $percentages = [];
        $filledList = [];
        $expectedList = [];

        foreach ($teachers as $teacher) {
            /** @var User $teacher */
            $expected = 0;
            foreach ($schedulesByTeacher->get($teacher->id, collect()) as $sched) {
                /** @var TeachingSchedule $sched */
                $expected += $dayCounts[$sched->day_of_week] ?? 0;
            }

            $filled = (int) ($filledCountsByTeacher->get($teacher->id) ?? 0);
            $percent = $expected > 0 ? min(100.0, round(($filled / $expected) * 100, 1)) : 0.0;

            $labels[] = $teacher->name;
            $percentages[] = $percent;
            $filledList[] = $filled;
            $expectedList[] = $expected;
        }

        return [
            'labels' => $labels,
            'percentages' => $percentages,
            'filled' => $filledList,
            'expected' => $expectedList,
        ];
    }
}
