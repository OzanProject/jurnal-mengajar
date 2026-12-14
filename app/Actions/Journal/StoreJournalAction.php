<?php

namespace App\Actions\Journal;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Jobs\SendWhatsappNotificationJob;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\JournalAttendance;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\JournalPhotoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StoreJournalAction
{
    public function __construct(
        private readonly JournalPhotoService $photoService,
    ) {}

    /**
     * Create or update a teaching journal with sparse attendance storage and optional Alpa alert.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(
        User $teacher,
        array $data,
        ?UploadedFile $photo = null,
        ?TeachingJournal $existingJournal = null
    ): TeachingJournal {
        $activeYear = AcademicYear::active();
        $schedule = ! empty($data['schedule_id'])
            ? TeachingSchedule::query()->find($data['schedule_id'])
            : null;

        $classroomId = (int) ($schedule?->classroom_id ?? $data['classroom_id']);
        $subjectId = (int) ($schedule?->subject_id ?? $data['subject_id']);
        $academicYearId = (int) ($existingJournal?->academic_year_id ?? $schedule?->academic_year_id ?? $activeYear?->id);

        $isSubstitute = (bool) ($data['is_substitute'] ?? false);
        if ($schedule && $schedule->teacher_id !== $teacher->id) {
            $isSubstitute = true;
        }

        $targetStatus = ($data['submit_action'] ?? 'submitted') === 'draft'
            ? JournalStatus::Draft
            : JournalStatus::Submitted;

        $wasPreviouslySubmitted = $existingJournal?->status === JournalStatus::Submitted;

        $newPhotoPath = null;
        if ($photo !== null) {
            $newPhotoPath = $this->photoService->store($photo);
        }

        $journal = DB::transaction(function () use (
            $teacher,
            $data,
            $existingJournal,
            $academicYearId,
            $schedule,
            $classroomId,
            $subjectId,
            $isSubstitute,
            $targetStatus,
            $newPhotoPath
        ): TeachingJournal {
            $totalActiveStudents = Student::query()
                ->where('classroom_id', $classroomId)
                ->where('is_active', true)
                ->count();

            $meetingNumber = ! empty($data['meeting_number'])
                ? (int) $data['meeting_number']
                : ($existingJournal?->meeting_number ?? TeachingJournal::nextMeetingNumber($academicYearId, $classroomId, $subjectId));

            $weekNumber = ! empty($data['week_number'])
                ? (int) $data['week_number']
                : ($existingJournal?->week_number ?? Carbon::parse($data['date'])->weekOfMonth);

            $attributes = [
                'academic_year_id' => $academicYearId,
                'schedule_id' => $schedule?->id,
                'teacher_id' => $teacher->id,
                'subject_id' => $subjectId,
                'classroom_id' => $classroomId,
                'date' => $data['date'],
                'week_number' => $weekNumber,
                'meeting_number' => $meetingNumber,
                'start_period' => (int) ($data['start_period'] ?? $schedule?->start_period ?? 1),
                'end_period' => (int) ($data['end_period'] ?? $schedule?->end_period ?? 1),
                'learning_objective' => isset($data['learning_objective']) && trim((string) $data['learning_objective']) !== '' ? trim((string) $data['learning_objective']) : null,
                'topic' => trim((string) $data['topic']),
                'learning_activities' => trim((string) $data['learning_activities']),
                'evaluation' => isset($data['evaluation']) && trim((string) $data['evaluation']) !== '' ? trim((string) $data['evaluation']) : null,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
                'follow_up' => isset($data['follow_up']) && trim((string) $data['follow_up']) !== '' ? trim((string) $data['follow_up']) : null,
                'total_students_snapshot' => $totalActiveStudents,
                'is_substitute' => $isSubstitute,
                'status' => $targetStatus,
                'submitted_at' => $targetStatus === JournalStatus::Submitted ? now() : null,
            ];

            if ($targetStatus === JournalStatus::Submitted) {
                $attributes['principal_note'] = null;
            }

            if ($newPhotoPath !== null) {
                $oldPath = $existingJournal?->photo_path;
                $attributes['photo_path'] = $newPhotoPath;
                if ($oldPath) {
                    $this->photoService->delete($oldPath);
                }
            }

            if ($existingJournal) {
                $existingJournal->update($attributes);
                $journal = $existingJournal->fresh();
            } else {
                $journal = TeachingJournal::query()->create($attributes);
            }

            // Sparse attendance storage: only store non-present (S, I, A) records.
            $journal->attendances()->delete();

            $validStudentIds = Student::query()
                ->where('classroom_id', $classroomId)
                ->where('is_active', true)
                ->pluck('id')
                ->all();

            $validLookup = array_flip($validStudentIds);
            $attendancesInput = is_array($data['attendances'] ?? null) ? $data['attendances'] : [];

            $rowsToInsert = [];
            $now = now();

            foreach ($attendancesInput as $studentId => $statusValue) {
                $studentIdInt = (int) $studentId;
                $statusEnum = AttendanceStatus::tryFrom((string) $statusValue);

                if ($statusEnum !== null && isset($validLookup[$studentIdInt])) {
                    $rowsToInsert[] = [
                        'teaching_journal_id' => $journal->id,
                        'student_id' => $studentIdInt,
                        'status' => $statusEnum->value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($rowsToInsert !== []) {
                JournalAttendance::query()->insert($rowsToInsert);
            }

            return $journal->load(['classroom.homeroomTeacher', 'subject', 'teacher', 'attendances.student']);
        });

        if ($targetStatus === JournalStatus::Submitted && ! $wasPreviouslySubmitted) {
            $this->dispatchAlpaAlerts($journal);
        }

        return $journal;
    }

    protected function dispatchAlpaAlerts(TeachingJournal $journal): void
    {
        $setting = SchoolSetting::current();

        if (! $setting->wa_enabled || ! $setting->wa_alpa_alert_enabled) {
            return;
        }

        /** @var list<Student> $alpaStudents */
        $alpaStudents = [];
        foreach ($journal->attendances as $attendance) {
            /** @var JournalAttendance $attendance */
            if ($attendance->status === AttendanceStatus::Alpa && $attendance->student !== null) {
                $alpaStudents[] = $attendance->student;
            }
        }

        if ($alpaStudents === []) {
            return;
        }

        /** @var Classroom|null $classroom */
        $classroom = $journal->classroom;
        $dateFormatted = Carbon::parse($journal->date)->format('d/m/Y');
        $subjectName = $journal->subject?->name ?? '-';
        $teacherName = $journal->teacher?->name ?? '-';
        $studentNamesList = implode("\n", array_map(fn (Student $student): string => "- {$student->name}", $alpaStudents));

        // Notify Homeroom Teacher (Wali Kelas)
        if ($classroom?->homeroomTeacher?->phone) {
            $message = "*[PERINGATAN SISWA ALPA]*\n"
                ."Yth. Wali Kelas {$classroom->name} ({$classroom->homeroomTeacher->name}),\n\n"
                ."Pada tanggal {$dateFormatted} ({$journal->period_range}), mata pelajaran *{$subjectName}* (Guru: {$teacherName}), tercatat siswa berstatus *ALPA (Tanpa Keterangan)*:\n"
                ."{$studentNamesList}\n\n"
                ."Mohon tindak lanjut konfirmasi kehadiran siswa.\n"
                ."_{$setting->name}_";

            $log = WhatsappLog::query()->create([
                'recipient_phone' => $classroom->homeroomTeacher->phone,
                'recipient_name' => $classroom->homeroomTeacher->name.' (Wali Kelas)',
                'type' => WhatsappLogType::AlpaAlert,
                'message' => $message,
                'status' => WhatsappLogStatus::Pending,
            ]);

            SendWhatsappNotificationJob::dispatch($log->id);
        }

        // Optionally notify parents
        if ($setting->wa_notify_parent) {
            foreach ($alpaStudents as $student) {
                if (! $student->parent_phone) {
                    continue;
                }

                $parentMessage = "*[PEMBERITAHUAN KEHADIRAN SISWA]*\n"
                    ."Yth. Orang Tua/Wali dari *{$student->name}* (Kelas {$classroom?->name}),\n\n"
                    ."Diinformasikan bahwa pada tanggal {$dateFormatted} ({$journal->period_range}), mata pelajaran *{$subjectName}*, ananda tercatat *TIDAK HADIR TANPA KETERANGAN (ALPA)*.\n"
                    ."Mohon segera menghubungi Wali Kelas atau pihak sekolah.\n\n"
                    ."_{$setting->name}_";

                $log = WhatsappLog::query()->create([
                    'recipient_phone' => $student->parent_phone,
                    'recipient_name' => 'Ortu/Wali '.$student->name,
                    'type' => WhatsappLogType::AlpaAlert,
                    'message' => $parentMessage,
                    'status' => WhatsappLogStatus::Pending,
                ]);

                SendWhatsappNotificationJob::dispatch($log->id);
            }
        }
    }
}
