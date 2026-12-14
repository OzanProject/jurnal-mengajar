<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Models\Extracurricular;
use App\Models\ExtracurricularAttendance;
use App\Models\ExtracurricularJournal;
use App\Models\ExtracurricularMember;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ExtracurricularReportService
{
    /**
     * Build per-member attendance recap & recommended report-card predicate for an extracurricular.
     *
     * @return array{
     *     total_sessions: int,
     *     rows: Collection<int, array{
     *         nisn: string,
     *         student_name: string,
     *         gender: string,
     *         classroom_name: string,
     *         role_title: string,
     *         hadir: int,
     *         sakit: int,
     *         izin: int,
     *         alpa: int,
     *         percentage: float,
     *         predicate: string
     *     }>
     * }
     */
    public function memberAttendanceRecap(Extracurricular $extracurricular, Carbon $startDate, Carbon $endDate): array
    {
        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $journalIds = ExtracurricularJournal::query()
            ->where('extracurricular_id', $extracurricular->id)
            ->whereIn('status', [JournalStatus::Submitted->value, JournalStatus::Verified->value])
            ->whereDate('date', '>=', $startDate->toDateString())
            ->whereDate('date', '<=', $endDate->toDateString())
            ->pluck('id')
            ->all();

        $totalSessions = count($journalIds);

        $members = ExtracurricularMember::query()
            ->with(['student.classroom'])
            ->where('extracurricular_id', $extracurricular->id)
            ->where('is_active', true)
            ->orderByHierarchy()
            ->get();

        /** @var array<int, array{S: int, I: int, A: int}> $absenceCounts */
        $absenceCounts = [];
        if ($journalIds !== []) {
            $attendances = ExtracurricularAttendance::query()
                ->whereIn('extracurricular_journal_id', $journalIds)
                ->get();

            foreach ($attendances as $att) {
                /** @var ExtracurricularAttendance $att */
                $sid = $att->student_id;
                if (! isset($absenceCounts[$sid])) {
                    $absenceCounts[$sid] = ['S' => 0, 'I' => 0, 'A' => 0];
                }
                if ($att->status === AttendanceStatus::Sakit) {
                    $absenceCounts[$sid]['S']++;
                } elseif ($att->status === AttendanceStatus::Izin) {
                    $absenceCounts[$sid]['I']++;
                } elseif ($att->status === AttendanceStatus::Alpa) {
                    $absenceCounts[$sid]['A']++;
                }
            }
        }

        $rows = [];
        foreach ($members as $member) {
            /** @var ExtracurricularMember $member */
            $counts = $absenceCounts[$member->student_id] ?? ['S' => 0, 'I' => 0, 'A' => 0];
            $absent = $counts['S'] + $counts['I'] + $counts['A'];
            $hadir = max(0, $totalSessions - $absent);
            $percentage = $totalSessions > 0 ? round(($hadir / $totalSessions) * 100, 1) : 100.0;

            $predicate = match (true) {
                $totalSessions === 0 => '-',
                $percentage >= 90.0 && $counts['A'] === 0 => 'Sangat Baik (A)',
                $percentage >= 75.0 => 'Baik (B)',
                $percentage >= 60.0 => 'Cukup (C)',
                default => 'Kurang (D)',
            };

            $rows[] = [
                'nisn' => $member->student?->nisn ?? '-',
                'student_name' => $member->student?->name ?? '-',
                'gender' => $member->student?->gender ?? '-',
                'classroom_name' => $member->student?->classroom?->name ?? '-',
                'role_title' => $member->role_title,
                'hadir' => $hadir,
                'sakit' => $counts['S'],
                'izin' => $counts['I'],
                'alpa' => $counts['A'],
                'percentage' => $percentage,
                'predicate' => $predicate,
            ];
        }

        return [
            'total_sessions' => $totalSessions,
            'rows' => collect($rows),
        ];
    }
}
