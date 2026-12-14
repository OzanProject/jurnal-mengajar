<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\DutySchedule;
use App\Models\Holiday;
use App\Models\LessonPeriod;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $teacher */
        $teacher = $request->user();
        $activeYear = AcademicYear::active();
        $today = now();
        $dayOfWeek = $today->dayOfWeekIso;
        $isHoliday = Holiday::isHoliday($today, $activeYear?->id);

        $scheduleCards = $this->buildScheduleCards($teacher, $activeYear, $today);

        $revisionJournals = TeachingJournal::query()
            ->with(['classroom', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->where('status', JournalStatus::Revision)
            ->latest('date')
            ->get();

        $monthlyCount = TeachingJournal::query()
            ->where('teacher_id', $teacher->id)
            ->whereYear('date', $today->year)
            ->whereMonth('date', $today->month)
            ->count();

        $draftCount = TeachingJournal::query()
            ->where('teacher_id', $teacher->id)
            ->where('status', JournalStatus::Draft)
            ->count();

        $todayDutyOfficers = DutySchedule::query()
            ->with('teacher')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->where('day_of_week', $dayOfWeek)
            ->get();

        $isOnDutyToday = $todayDutyOfficers->contains('teacher_id', $teacher->id);

        return view('teacher.dashboard', compact(
            'activeYear',
            'today',
            'isHoliday',
            'scheduleCards',
            'revisionJournals',
            'monthlyCount',
            'draftCount',
            'todayDutyOfficers',
            'isOnDutyToday'
        ));
    }

    /**
     * @return Collection<int, array{
     *     schedule: TeachingSchedule,
     *     journal: ?TeachingJournal,
     *     card_state: string,
     *     card_color: string,
     *     state_label: string,
     *     time_range: string
     * }>
     */
    protected function buildScheduleCards(User $teacher, ?AcademicYear $activeYear, CarbonInterface $today): Collection
    {
        $dayOfWeek = $today->dayOfWeekIso;
        $currentTime = $today->format('H:i:s');

        /** @var array<int, LessonPeriod> $periods */
        $periods = [];
        foreach (LessonPeriod::query()->get() as $period) {
            /** @var LessonPeriod $period */
            $periods[$period->period_number] = $period;
        }

        $todaySchedules = TeachingSchedule::query()
            ->with(['classroom', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->where('day_of_week', $dayOfWeek)
            ->orderBy('start_period')
            ->get();

        /** @var array<int, TeachingJournal> $todayJournalsBySchedule */
        $todayJournalsBySchedule = [];
        $todayJournals = TeachingJournal::query()
            ->whereDate('date', $today->toDateString())
            ->whereIn('schedule_id', $todaySchedules->pluck('id'))
            ->get();

        foreach ($todayJournals as $journal) {
            /** @var TeachingJournal $journal */
            if ($journal->schedule_id !== null) {
                $todayJournalsBySchedule[$journal->schedule_id] = $journal;
            }
        }

        $cards = [];
        foreach ($todaySchedules as $schedule) {
            /** @var TeachingSchedule $schedule */
            $journal = $todayJournalsBySchedule[$schedule->id] ?? null;
            $startPeriodObj = $periods[$schedule->start_period] ?? null;
            $endPeriodObj = $periods[$schedule->end_period] ?? null;
            $startTime = $startPeriodObj !== null ? $startPeriodObj->effectiveStartTime($dayOfWeek) : '07:00:00';
            $endTime = $endPeriodObj !== null ? $endPeriodObj->effectiveEndTime($dayOfWeek) : '15:00:00';

            if ($journal !== null) {
                $cardState = 'filled';
                $cardColor = 'success';
                $stateLabel = $journal->status->label();
            } elseif ($currentTime < $startTime) {
                $cardState = 'upcoming';
                $cardColor = 'secondary';
                $stateLabel = 'Belum Waktunya';
            } else {
                $cardState = 'pending';
                $cardColor = 'warning';
                $stateLabel = 'Belum Diisi';
            }

            $cards[] = [
                'schedule' => $schedule,
                'journal' => $journal,
                'card_state' => $cardState,
                'card_color' => $cardColor,
                'state_label' => $stateLabel,
                'time_range' => substr($startTime, 0, 5).' - '.substr($endTime, 0, 5),
            ];
        }

        return collect($cards);
    }
}
