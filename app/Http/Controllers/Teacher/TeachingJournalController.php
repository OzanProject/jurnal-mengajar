<?php

namespace App\Http\Controllers\Teacher;

use App\Actions\Journal\StoreJournalAction;
use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJournalRequest;
use App\Http\Requests\UpdateJournalRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Services\JournalPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeachingJournalController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();
        $month = (string) $request->query('month', now()->format('Y-m'));
        $statusFilter = trim((string) $request->query('status', ''));

        $journals = TeachingJournal::query()
            ->with(['classroom', 'subject', 'attendances', 'verifier'])
            ->where('teacher_id', $teacher->id)
            ->when(preg_match('/^\d{4}-\d{2}$/', $month) === 1, function ($q) use ($month): void {
                [$year, $mon] = explode('-', $month);
                $q->whereYear('date', (int) $year)->whereMonth('date', (int) $mon);
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('date')
            ->orderByDesc('start_period')
            ->paginate(20)
            ->withQueryString();

        $statuses = JournalStatus::cases();

        return view('teacher.journals.index', compact('journals', 'month', 'statusFilter', 'statuses'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $activeYear = AcademicYear::active();

        if (! $activeYear) {
            return redirect()
                ->route('guru.dashboard')
                ->with('error', 'Belum ada Tahun Ajaran aktif. Hubungi Admin Sekolah.');
        }

        $schedule = null;
        if ($request->filled('schedule_id')) {
            $schedule = TeachingSchedule::query()
                ->with(['classroom', 'subject', 'teacher'])
                ->find($request->integer('schedule_id'));

            if ($schedule) {
                $existing = TeachingJournal::query()
                    ->where('schedule_id', $schedule->id)
                    ->whereDate('date', now()->toDateString())
                    ->first();

                if ($existing) {
                    return redirect()
                        ->route('guru.journals.show', $existing)
                        ->with('info', 'Jurnal untuk jadwal hari ini sudah tersimpan.');
                }
            }
        }

        $classrooms = Classroom::query()
            ->where('academic_year_id', $activeYear->id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()->orderBy('name')->get();

        // Provide today's schedules of other teachers so a substitute teacher can optionally bind to the original schedule.
        $todayAllSchedules = TeachingSchedule::query()
            ->with(['teacher', 'classroom', 'subject'])
            ->where('academic_year_id', $activeYear->id)
            ->where('day_of_week', now()->dayOfWeekIso)
            ->orderBy('start_period')
            ->get();

        $selectedClassroomId = $schedule?->classroom_id ?? $request->integer('classroom_id');
        $selectedSubjectId = $schedule?->subject_id ?? $request->integer('subject_id');
        $students = $selectedClassroomId
            ? Student::query()->where('classroom_id', $selectedClassroomId)->where('is_active', true)->orderBy('name')->get()
            : collect();

        $setting = SchoolSetting::current();
        $suggestedWeekNumber = now()->weekOfMonth;
        $suggestedMeetingNumber = ($selectedClassroomId && $selectedSubjectId)
            ? TeachingJournal::nextMeetingNumber($activeYear->id, $selectedClassroomId, $selectedSubjectId)
            : 1;

        return view('teacher.journals.create', compact(
            'schedule',
            'setting',
            'activeYear',
            'classrooms',
            'subjects',
            'students',
            'todayAllSchedules',
            'suggestedWeekNumber',
            'suggestedMeetingNumber'
        ));
    }

    public function store(StoreJournalRequest $request, StoreJournalAction $action): RedirectResponse
    {
        $journal = $action->execute(
            teacher: $request->user(),
            data: $request->validated(),
            photo: $request->file('photo'),
        );

        $message = $journal->status === JournalStatus::Draft
            ? 'Jurnal berhasil disimpan sebagai Draft. Anda dapat melengkapinya sebelum dikirim ke Kepala Sekolah.'
            : 'Jurnal mengajar berhasil disimpan dan dikirim untuk verifikasi Kepala Sekolah.';

        return redirect()
            ->route('guru.dashboard')
            ->with('success', $message);
    }

    public function show(TeachingJournal $journal): View
    {
        Gate::authorize('view', $journal);

        $journal->load(['classroom', 'subject', 'teacher', 'verifier', 'attendances.student', 'schedule']);
        $summary = $journal->attendanceSummary();

        return view('teacher.journals.show', compact('journal', 'summary'));
    }

    public function edit(TeachingJournal $journal): View
    {
        Gate::authorize('update', $journal);

        $journal->load(['classroom', 'subject', 'attendances', 'schedule']);
        $students = Student::query()
            ->where('classroom_id', $journal->classroom_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $attendanceMap = $journal->attendances->pluck('status', 'student_id')
            ->map(fn ($status): string => $status->value)
            ->all();

        return view('teacher.journals.edit', compact('journal', 'students', 'attendanceMap'));
    }

    public function update(UpdateJournalRequest $request, TeachingJournal $journal, StoreJournalAction $action): RedirectResponse
    {
        $validated = $request->validated();
        $validated['schedule_id'] = $journal->schedule_id;
        $validated['classroom_id'] = $journal->classroom_id;
        $validated['subject_id'] = $journal->subject_id;
        $validated['date'] = $journal->date->toDateString();
        $validated['is_substitute'] = $journal->is_substitute;

        $updated = $action->execute(
            teacher: $request->user(),
            data: $validated,
            photo: $request->file('photo'),
            existingJournal: $journal,
        );

        $message = $updated->status === JournalStatus::Draft
            ? 'Perubahan Draft jurnal berhasil disimpan.'
            : 'Jurnal berhasil diperbarui dan dikirim ke Kepala Sekolah.';

        return redirect()
            ->route('guru.journals.show', $updated)
            ->with('success', $message);
    }

    public function destroy(TeachingJournal $journal, JournalPhotoService $photoService): RedirectResponse
    {
        Gate::authorize('delete', $journal);

        $photoService->delete($journal->photo_path);
        $journal->delete();

        return redirect()
            ->route('guru.journals.index')
            ->with('success', 'Jurnal mengajar berhasil dihapus.');
    }

    public function bulkAction(Request $request, JournalPhotoService $photoService): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['submit', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:teaching_journals,id'],
        ]);

        $journals = TeachingJournal::query()
            ->where('teacher_id', $request->user()->id)
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->get();

        if ($validated['action'] === 'submit') {
            $submittedCount = 0;

            foreach ($journals as $journal) {
                /** @var TeachingJournal $journal */
                if (! in_array($journal->status, [JournalStatus::Draft, JournalStatus::Revision], true)) {
                    continue;
                }

                $journal->update([
                    'status' => JournalStatus::Submitted,
                    'submitted_at' => now(),
                ]);
                $submittedCount++;
            }

            return redirect()
                ->route('guru.journals.index')
                ->with('success', "{$submittedCount} jurnal (Draft/Revisi) berhasil dikirim ke Kepala Sekolah.");
        }

        $deletedCount = 0;
        $skippedVerified = 0;

        foreach ($journals as $journal) {
            /** @var TeachingJournal $journal */
            if ($journal->status === JournalStatus::Verified) {
                $skippedVerified++;

                continue;
            }

            $photoService->delete($journal->photo_path);
            $journal->delete();
            $deletedCount++;
        }

        $extra = $skippedVerified > 0 ? " ({$skippedVerified} jurnal sudah ACC dilewati karena terkunci)" : '';

        return redirect()
            ->route('guru.journals.index')
            ->with('success', "{$deletedCount} jurnal berhasil dihapus secara massal{$extra}.");
    }

    public function classroomStudents(Classroom $classroom): JsonResponse
    {
        $students = Student::query()
            ->where('classroom_id', $classroom->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'nisn', 'name', 'gender']);

        return response()->json(['students' => $students]);
    }

    public function nextMeeting(Request $request): JsonResponse
    {
        $activeYear = AcademicYear::active();
        $classroomId = $request->integer('classroom_id');
        $subjectId = $request->integer('subject_id');

        if (! $activeYear || $classroomId <= 0 || $subjectId <= 0) {
            return response()->json(['next_meeting' => 1]);
        }

        return response()->json([
            'next_meeting' => TeachingJournal::nextMeetingNumber($activeYear->id, $classroomId, $subjectId),
        ]);
    }
}
