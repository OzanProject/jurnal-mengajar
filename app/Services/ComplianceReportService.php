<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Holiday;
use App\Models\JournalAttendance;
use App\Models\LessonPeriod;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ComplianceReportService
{
    /**
     * Build teacher compliance matrix comparing expected scheduled load vs filled journals and late submissions.
     *
     * @return Collection<int, array{
     *     teacher: User,
     *     expected: int,
     *     filled: int,
     *     verified: int,
     *     deviation: int,
     *     percentage: float,
     *     late_count: int
     * }>
     */
    public function teacherCompliance(AcademicYear $academicYear, Carbon $startDate, Carbon $endDate): Collection
    {
        $dayCounts = $this->countEffectiveWeekdays($academicYear->id, $startDate, $endDate);
        $periods = $this->loadLessonPeriodMap();

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $schedulesByTeacher = TeachingSchedule::query()
            ->where('academic_year_id', $academicYear->id)
            ->get()
            ->groupBy('teacher_id');

        $journalsByTeacher = TeachingJournal::query()
            ->where('academic_year_id', $academicYear->id)
            ->whereDate('date', '>=', $startDate->toDateString())
            ->whereDate('date', '<=', $endDate->toDateString())
            ->whereIn('status', [JournalStatus::Submitted->value, JournalStatus::Verified->value])
            ->get()
            ->groupBy('teacher_id');

        $results = [];

        foreach ($teachers as $teacher) {
            /** @var User $teacher */
            $expected = 0;
            foreach ($schedulesByTeacher->get($teacher->id, collect()) as $sched) {
                /** @var TeachingSchedule $sched */
                $expected += $dayCounts[$sched->day_of_week] ?? 0;
            }

            /** @var Collection<int, TeachingJournal> $teacherJournals */
            $teacherJournals = $journalsByTeacher->get($teacher->id, collect());
            $filled = $teacherJournals->count();
            $verified = $teacherJournals->where('status', JournalStatus::Verified)->count();
            $deviation = $filled - $expected;
            $percentage = $expected > 0 ? min(100.0, round(($filled / $expected) * 100, 1)) : ($filled > 0 ? 100.0 : 0.0);

            $results[] = [
                'teacher' => $teacher,
                'expected' => $expected,
                'filled' => $filled,
                'verified' => $verified,
                'deviation' => $deviation,
                'percentage' => $percentage,
                'late_count' => $this->countLateSubmissions($teacherJournals, $periods),
            ];
        }

        return collect($results);
    }

    /**
     * Build student absence recap grouped by student + subject + classroom.
     *
     * @return Collection<int, array{
     *     nisn: string,
     *     student_name: string,
     *     classroom_name: string,
     *     subject_name: string,
     *     sakit: int,
     *     izin: int,
     *     alpa: int,
     *     total: int
     * }>
     */
    public function studentAbsenceRecap(
        AcademicYear $academicYear,
        Carbon $startDate,
        Carbon $endDate,
        ?int $classroomId = null,
        ?int $subjectId = null
    ): Collection {
        $rows = JournalAttendance::query()
            ->with(['student', 'teachingJournal.classroom', 'teachingJournal.subject'])
            ->whereHas('teachingJournal', function ($q) use ($academicYear, $startDate, $endDate, $classroomId, $subjectId): void {
                $q->where('academic_year_id', $academicYear->id)
                    ->whereDate('date', '>=', $startDate->toDateString())
                    ->whereDate('date', '<=', $endDate->toDateString())
                    ->when($classroomId, fn ($sub) => $sub->where('classroom_id', $classroomId))
                    ->when($subjectId, fn ($sub) => $sub->where('subject_id', $subjectId));
            })
            ->get();

        /** @var array<string, list<JournalAttendance>> $grouped */
        $grouped = [];
        foreach ($rows as $attendance) {
            /** @var JournalAttendance $attendance */
            $key = "{$attendance->student_id}|{$attendance->teachingJournal?->classroom_id}|{$attendance->teachingJournal?->subject_id}";
            $grouped[$key][] = $attendance;
        }

        $recap = [];
        foreach ($grouped as $items) {
            $first = $items[0];
            $sakit = 0;
            $izin = 0;
            $alpa = 0;

            foreach ($items as $item) {
                if ($item->status === AttendanceStatus::Sakit) {
                    $sakit++;
                } elseif ($item->status === AttendanceStatus::Izin) {
                    $izin++;
                } elseif ($item->status === AttendanceStatus::Alpa) {
                    $alpa++;
                }
            }

            $recap[] = [
                'nisn' => $first->student?->nisn ?? '-',
                'student_name' => $first->student?->name ?? '-',
                'classroom_name' => $first->teachingJournal?->classroom?->name ?? '-',
                'subject_name' => $first->teachingJournal?->subject?->name ?? '-',
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'total' => $sakit + $izin + $alpa,
            ];
        }

        return collect($recap)
            ->sortByDesc('alpa')
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Rank students with frequent unexcused absences (Alpa / bolos) for early-warning intervention.
     *
     * @param  list<int>|null  $allowedClassroomIds
     * @return Collection<int, array{
     *     student_id: int,
     *     nisn: string,
     *     student_name: string,
     *     gender: string,
     *     classroom_name: string,
     *     homeroom_teacher_name: string,
     *     parent_phone: ?string,
     *     alpa_sessions: int,
     *     alpa_days: int,
     *     sakit: int,
     *     izin: int,
     *     total_absent: int,
     *     subjects_skipped: string,
     *     last_alpa_date: ?string,
     *     risk_level: string,
     *     risk_badge: string
     * }>
     */
    public function frequentTruants(
        AcademicYear $academicYear,
        Carbon $startDate,
        Carbon $endDate,
        ?int $classroomId = null,
        int $minAlpa = 1,
        ?array $allowedClassroomIds = null,
        ?int $periodFrom = null,
        ?int $periodTo = null
    ): Collection {
        if ($allowedClassroomIds !== null && $allowedClassroomIds === []) {
            return collect();
        }

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        if ($periodFrom !== null && $periodTo !== null && $periodFrom > $periodTo) {
            [$periodFrom, $periodTo] = [$periodTo, $periodFrom];
        }

        $rows = JournalAttendance::query()
            ->with(['student.classroom.homeroomTeacher', 'teachingJournal.classroom.homeroomTeacher', 'teachingJournal.subject'])
            ->whereHas('teachingJournal', function ($q) use ($academicYear, $startDate, $endDate, $classroomId, $allowedClassroomIds, $periodFrom, $periodTo): void {
                $q->where('academic_year_id', $academicYear->id)
                    ->whereDate('date', '>=', $startDate->toDateString())
                    ->whereDate('date', '<=', $endDate->toDateString())
                    ->when($classroomId, fn ($sub) => $sub->where('classroom_id', $classroomId))
                    ->when($allowedClassroomIds !== null, fn ($sub) => $sub->whereIn('classroom_id', $allowedClassroomIds))
                    ->when($periodFrom !== null, fn ($sub) => $sub->where('end_period', '>=', $periodFrom))
                    ->when($periodTo !== null, fn ($sub) => $sub->where('start_period', '<=', $periodTo));
            })
            ->get();

        /** @var array<int, list<JournalAttendance>> $byStudent */
        $byStudent = [];
        foreach ($rows as $attendance) {
            /** @var JournalAttendance $attendance */
            if (! $attendance->student_id) {
                continue;
            }
            $byStudent[$attendance->student_id][] = $attendance;
        }

        $ranked = [];
        foreach ($byStudent as $studentId => $items) {
            $alpaSessions = 0;
            $sakit = 0;
            $izin = 0;
            /** @var array<string, bool> $alpaDates */
            $alpaDates = [];
            /** @var array<string, int> $subjectCounts */
            $subjectCounts = [];
            $lastAlpaIso = null;

            foreach ($items as $item) {
                if ($item->status === AttendanceStatus::Alpa) {
                    $alpaSessions++;
                    $dateIso = $item->teachingJournal?->date
                        ? Carbon::parse($item->teachingJournal->date)->toDateString()
                        : null;
                    if ($dateIso !== null) {
                        $alpaDates[$dateIso] = true;
                        if ($lastAlpaIso === null || $dateIso > $lastAlpaIso) {
                            $lastAlpaIso = $dateIso;
                        }
                    }
                    $subjName = $item->teachingJournal?->subject?->name;
                    if ($subjName) {
                        $subjectCounts[$subjName] = ($subjectCounts[$subjName] ?? 0) + 1;
                    }
                } elseif ($item->status === AttendanceStatus::Sakit) {
                    $sakit++;
                } elseif ($item->status === AttendanceStatus::Izin) {
                    $izin++;
                }
            }

            if ($alpaSessions < max(1, $minAlpa)) {
                continue;
            }

            arsort($subjectCounts);
            $subjectParts = [];
            foreach (array_slice($subjectCounts, 0, 3, true) as $subj => $cnt) {
                $subjectParts[] = "{$subj} ({$cnt}×)";
            }

            $alpaDays = count($alpaDates);
            if ($alpaSessions >= 5 || $alpaDays >= 3) {
                $riskLevel = 'Kritis (Panggilan Ortu / SP)';
                $riskBadge = 'text-bg-danger';
            } elseif ($alpaSessions >= 3 || $alpaDays >= 2) {
                $riskLevel = 'Waspada (Pembinaan BK)';
                $riskBadge = 'text-bg-warning';
            } else {
                $riskLevel = 'Pantau';
                $riskBadge = 'text-bg-info';
            }

            $first = $items[0];
            $classroom = $first->student?->classroom ?? $first->teachingJournal?->classroom;

            $ranked[] = [
                'student_id' => $studentId,
                'nisn' => $first->student?->nisn ?? '-',
                'student_name' => $first->student?->name ?? '-',
                'gender' => $first->student?->gender ?? '-',
                'classroom_name' => $classroom?->name ?? '-',
                'homeroom_teacher_name' => $classroom?->homeroomTeacher?->name ?? '-',
                'parent_phone' => $first->student?->parent_phone,
                'alpa_sessions' => $alpaSessions,
                'alpa_days' => $alpaDays,
                'sakit' => $sakit,
                'izin' => $izin,
                'total_absent' => $alpaSessions + $sakit + $izin,
                'subjects_skipped' => implode(', ', $subjectParts) ?: '-',
                'last_alpa_date' => $lastAlpaIso ? Carbon::parse($lastAlpaIso)->format('d/m/Y') : null,
                'last_alpa_sort' => $lastAlpaIso ?? '',
                'risk_level' => $riskLevel,
                'risk_badge' => $riskBadge,
            ];
        }

        usort($ranked, static function (array $a, array $b): int {
            if ($b['alpa_sessions'] !== $a['alpa_sessions']) {
                return $b['alpa_sessions'] <=> $a['alpa_sessions'];
            }
            if ($b['alpa_days'] !== $a['alpa_days']) {
                return $b['alpa_days'] <=> $a['alpa_days'];
            }

            return strcmp($b['last_alpa_sort'], $a['last_alpa_sort']);
        });

        return collect($ranked)->map(static function (array $item): array {
            unset($item['last_alpa_sort']);

            return $item;
        });
    }

    /**
     * @return array<int, int>
     */
    protected function countEffectiveWeekdays(int $academicYearId, Carbon $startDate, Carbon $endDate): array
    {
        $holidays = Holiday::query()
            ->where('academic_year_id', $academicYearId)
            ->whereDate('date', '>=', $startDate->toDateString())
            ->whereDate('date', '<=', $endDate->toDateString())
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

        return $dayCounts;
    }

    /**
     * @return array<int, LessonPeriod>
     */
    protected function loadLessonPeriodMap(): array
    {
        $periods = [];
        foreach (LessonPeriod::query()->get() as $period) {
            /** @var LessonPeriod $period */
            $periods[$period->period_number] = $period;
        }

        return $periods;
    }

    /**
     * @param  iterable<int, mixed>  $journals
     * @param  array<int, LessonPeriod>  $periods
     */
    protected function countLateSubmissions(iterable $journals, array $periods): int
    {
        $lateCount = 0;

        foreach ($journals as $journal) {
            /** @var TeachingJournal $journal */
            if (! $journal->submitted_at) {
                continue;
            }

            $journalDate = Carbon::parse($journal->date);
            $endPeriodObj = $periods[$journal->end_period] ?? null;
            $endPeriodTime = $endPeriodObj !== null
                ? $endPeriodObj->effectiveEndTime($journalDate->dayOfWeekIso)
                : '16:00:00';

            $deadline = Carbon::parse($journalDate->toDateString().' '.$endPeriodTime)->addHours(2);
            if ($journal->submitted_at->gt($deadline)) {
                $lateCount++;
            }
        }

        return $lateCount;
    }
}
