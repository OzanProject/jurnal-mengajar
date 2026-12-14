<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularAttendance;
use App\Models\ExtracurricularJournal;
use App\Models\ExtracurricularMember;
use App\Services\JournalPhotoService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExtracurricularJournalController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();
        $activeYear = AcademicYear::active();
        $month = (string) $request->query('month', now()->format('Y-m'));
        $extracurricularId = $request->integer('extracurricular_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $extracurriculars = Extracurricular::query()
            ->withCount('activeMembers')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->where('is_active', true)
            ->where(function ($q) use ($teacher): void {
                $q->where('coach_id', $teacher->id)
                    ->orWhereHas('coaches', fn ($sub) => $sub->where('users.id', $teacher->id));
            })
            ->orderBy('name')
            ->get();

        $myEkskulIds = $extracurriculars->pluck('id')->all();

        $journals = ExtracurricularJournal::query()
            ->with(['extracurricular', 'attendances', 'verifier'])
            ->where(function ($q) use ($teacher, $myEkskulIds): void {
                $q->where('coach_id', $teacher->id)
                    ->when($myEkskulIds !== [], fn ($sub) => $sub->orWhereIn('extracurricular_id', $myEkskulIds));
            })
            ->when($extracurricularId > 0, fn ($q) => $q->where('extracurricular_id', $extracurricularId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when(preg_match('/^\d{4}-\d{2}$/', $month) === 1, function ($q) use ($month): void {
                [$year, $mon] = explode('-', $month);
                $q->whereYear('date', (int) $year)->whereMonth('date', (int) $mon);
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $statuses = JournalStatus::cases();

        return view('teacher.extracurricular-journals.index', compact(
            'journals',
            'extracurriculars',
            'activeYear',
            'month',
            'extracurricularId',
            'statusFilter',
            'statuses'
        ));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $teacher = $request->user();
        $activeYear = AcademicYear::active();

        if (! $activeYear) {
            return redirect()
                ->route('guru.extracurricular-journals.index')
                ->with('error', 'Belum ada Tahun Ajaran aktif. Hubungi Admin/Kurikulum.');
        }

        $extracurriculars = Extracurricular::query()
            ->where('academic_year_id', $activeYear->id)
            ->where('is_active', true)
            ->where(function ($q) use ($teacher): void {
                $q->where('coach_id', $teacher->id)
                    ->orWhereHas('coaches', fn ($c) => $c->where('users.id', $teacher->id));
            })
            ->orderBy('name')
            ->get();

        if ($extracurriculars->isEmpty()) {
            return redirect()
                ->route('guru.extracurricular-journals.index')
                ->with('error', 'Anda belum ditugaskan sebagai pembina ekstrakurikuler pada tahun ajaran ini. Hubungi Admin/Kesiswaan.');
        }

        $requestedEkskulId = $request->integer('extracurricular_id');
        /** @var Extracurricular $selectedEkskul */
        $selectedEkskul = $extracurriculars->firstWhere('id', $requestedEkskulId) ?? $extracurriculars->first();

        $members = $this->loadActiveMembers($selectedEkskul->id);
        $suggestedMeetingNumber = ExtracurricularJournal::nextMeetingNumber($activeYear->id, $selectedEkskul->id);
        $suggestedWeekNumber = (int) now()->weekOfMonth;

        return view('teacher.extracurricular-journals.create', compact(
            'activeYear',
            'extracurriculars',
            'selectedEkskul',
            'members',
            'suggestedMeetingNumber',
            'suggestedWeekNumber'
        ));
    }

    public function store(Request $request, JournalPhotoService $photoService): RedirectResponse
    {
        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            return redirect()
                ->route('guru.extracurricular-journals.index')
                ->with('error', 'Tahun Ajaran aktif tidak ditemukan.');
        }

        $validated = $this->validateJournalPayload($request);
        $extracurricular = Extracurricular::query()->findOrFail((int) $validated['extracurricular_id']);

        if (! $extracurricular->isCoachedBy($request->user())) {
            abort(403, 'Anda hanya dapat mengisi jurnal untuk ekstrakurikuler yang Anda bina.');
        }

        $journal = DB::transaction(function () use ($request, $validated, $activeYear, $extracurricular, $photoService): ExtracurricularJournal {
            $memberCount = ExtracurricularMember::query()
                ->where('extracurricular_id', $extracurricular->id)
                ->where('is_active', true)
                ->count();

            $isDraft = ($validated['submit_mode'] ?? 'submit') === 'draft';
            $photoPath = $request->hasFile('photo')
                ? $photoService->store($request->file('photo'))
                : null;

            $meetingNumber = isset($validated['meeting_number']) && (int) $validated['meeting_number'] > 0
                ? (int) $validated['meeting_number']
                : ExtracurricularJournal::nextMeetingNumber($activeYear->id, $extracurricular->id);

            $weekNumber = isset($validated['week_number']) && (int) $validated['week_number'] > 0
                ? (int) $validated['week_number']
                : (int) Carbon::parse($validated['date'])->weekOfMonth;

            $created = ExtracurricularJournal::query()->create([
                'academic_year_id' => $activeYear->id,
                'extracurricular_id' => $extracurricular->id,
                'coach_id' => $request->user()->id,
                'date' => $validated['date'],
                'week_number' => $weekNumber,
                'meeting_number' => $meetingNumber,
                'start_time' => $validated['start_time'].':00',
                'end_time' => $validated['end_time'].':00',
                'location' => isset($validated['location']) && trim((string) $validated['location']) !== '' ? trim((string) $validated['location']) : $extracurricular->location,
                'topic' => trim($validated['topic']),
                'learning_objective' => $validated['learning_objective'] ?? null,
                'activities' => trim($validated['activities']),
                'evaluation' => $validated['evaluation'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'follow_up' => $validated['follow_up'] ?? null,
                'photo_path' => $photoPath,
                'total_members_snapshot' => $memberCount,
                'status' => $isDraft ? JournalStatus::Draft : JournalStatus::Submitted,
                'submitted_at' => $isDraft ? null : now(),
            ]);

            $this->syncSparseAttendances($created, (array) ($validated['attendance'] ?? []));

            return $created;
        });

        $msg = $journal->status === JournalStatus::Draft
            ? 'Draft jurnal ekstrakurikuler berhasil disimpan.'
            : 'Jurnal ekstrakurikuler berhasil dikirim ke Kepala Sekolah untuk supervisi.';

        return redirect()
            ->route('guru.extracurricular-journals.show', $journal)
            ->with('success', $msg);
    }

    public function show(ExtracurricularJournal $extracurricularJournal): View
    {
        Gate::authorize('view', $extracurricularJournal);

        $extracurricularJournal->load(['extracurricular', 'coach', 'verifier', 'attendances.student.classroom']);
        $summary = $extracurricularJournal->attendanceSummary();

        return view('teacher.extracurricular-journals.show', [
            'journal' => $extracurricularJournal,
            'summary' => $summary,
        ]);
    }

    public function edit(ExtracurricularJournal $extracurricularJournal): View
    {
        Gate::authorize('update', $extracurricularJournal);

        $extracurricularJournal->load(['extracurricular', 'attendances']);
        $members = $this->loadActiveMembers($extracurricularJournal->extracurricular_id);

        $attendanceMap = [];
        foreach ($extracurricularJournal->attendances as $att) {
            /** @var ExtracurricularAttendance $att */
            $attendanceMap[$att->student_id] = $att->status->value;
        }

        return view('teacher.extracurricular-journals.edit', [
            'journal' => $extracurricularJournal,
            'members' => $members,
            'attendanceMap' => $attendanceMap,
        ]);
    }

    public function update(Request $request, ExtracurricularJournal $extracurricularJournal, JournalPhotoService $photoService): RedirectResponse
    {
        Gate::authorize('update', $extracurricularJournal);

        $validated = $this->validateJournalPayload($request, isUpdate: true);

        DB::transaction(function () use ($request, $validated, $extracurricularJournal, $photoService): void {
            $isDraft = ($validated['submit_mode'] ?? 'submit') === 'draft';
            $photoPath = $extracurricularJournal->photo_path;

            if ($request->hasFile('photo')) {
                $photoService->delete($photoPath);
                $photoPath = $photoService->store($request->file('photo'));
            }

            $memberCount = ExtracurricularMember::query()
                ->where('extracurricular_id', $extracurricularJournal->extracurricular_id)
                ->where('is_active', true)
                ->count();

            $extracurricularJournal->update([
                'date' => $validated['date'],
                'week_number' => $validated['week_number'] ?? $extracurricularJournal->week_number,
                'meeting_number' => $validated['meeting_number'] ?? $extracurricularJournal->meeting_number,
                'start_time' => $validated['start_time'].':00',
                'end_time' => $validated['end_time'].':00',
                'location' => isset($validated['location']) && trim((string) $validated['location']) !== '' ? trim((string) $validated['location']) : null,
                'topic' => trim($validated['topic']),
                'learning_objective' => $validated['learning_objective'] ?? null,
                'activities' => trim($validated['activities']),
                'evaluation' => $validated['evaluation'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'follow_up' => $validated['follow_up'] ?? null,
                'photo_path' => $photoPath,
                'total_members_snapshot' => max($memberCount, $extracurricularJournal->total_members_snapshot),
                'status' => $isDraft ? JournalStatus::Draft : JournalStatus::Submitted,
                'submitted_at' => $isDraft ? null : now(),
            ]);

            $this->syncSparseAttendances($extracurricularJournal, (array) ($validated['attendance'] ?? []));
        });

        $msg = $extracurricularJournal->fresh()->status === JournalStatus::Draft
            ? 'Perubahan draft jurnal ekstrakurikuler disimpan.'
            : 'Jurnal ekstrakurikuler berhasil diperbarui dan dikirim ke Kepala Sekolah.';

        return redirect()
            ->route('guru.extracurricular-journals.show', $extracurricularJournal)
            ->with('success', $msg);
    }

    public function destroy(ExtracurricularJournal $extracurricularJournal, JournalPhotoService $photoService): RedirectResponse
    {
        Gate::authorize('delete', $extracurricularJournal);

        $photoService->delete($extracurricularJournal->photo_path);
        $extracurricularJournal->delete();

        return redirect()
            ->route('guru.extracurricular-journals.index')
            ->with('success', 'Jurnal ekstrakurikuler berhasil dihapus.');
    }

    public function bulkAction(Request $request, JournalPhotoService $photoService): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['submit', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:extracurricular_journals,id'],
        ]);

        $journals = ExtracurricularJournal::query()
            ->where('coach_id', $request->user()->id)
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->get();

        if ($validated['action'] === 'submit') {
            $submitted = 0;
            foreach ($journals as $journal) {
                /** @var ExtracurricularJournal $journal */
                if (! in_array($journal->status, [JournalStatus::Draft, JournalStatus::Revision], true)) {
                    continue;
                }
                $journal->update([
                    'status' => JournalStatus::Submitted,
                    'submitted_at' => now(),
                ]);
                $submitted++;
            }

            return redirect()
                ->route('guru.extracurricular-journals.index')
                ->with('success', "{$submitted} jurnal ekstrakurikuler berhasil dikirim ke Kepala Sekolah.");
        }

        $deleted = 0;
        $skipped = 0;
        foreach ($journals as $journal) {
            /** @var ExtracurricularJournal $journal */
            if ($journal->status === JournalStatus::Verified) {
                $skipped++;

                continue;
            }
            $photoService->delete($journal->photo_path);
            $journal->delete();
            $deleted++;
        }

        $extra = $skipped > 0 ? " ({$skipped} jurnal sudah ACC dilewati)" : '';

        return redirect()
            ->route('guru.extracurricular-journals.index')
            ->with('success', "{$deleted} jurnal ekstrakurikuler berhasil dihapus{$extra}.");
    }

    public function roster(Request $request, Extracurricular $extracurricular): JsonResponse
    {
        if (! $extracurricular->isCoachedBy($request->user())) {
            abort(403, 'Anda hanya dapat mengakses daftar anggota ekstrakurikuler yang Anda bina.');
        }

        $activeYear = AcademicYear::active();
        $members = $this->loadActiveMembers($extracurricular->id)->map(static function (ExtracurricularMember $member): array {
            return [
                'student_id' => $member->student_id,
                'nisn' => $member->student?->nisn ?? '-',
                'name' => $member->student?->name ?? '-',
                'gender' => $member->student?->gender ?? '-',
                'classroom_name' => $member->student?->classroom?->name ?? '-',
                'role_title' => $member->role_title,
            ];
        })->values();

        return response()->json([
            'members' => $members,
            'next_meeting' => $activeYear
                ? ExtracurricularJournal::nextMeetingNumber($activeYear->id, $extracurricular->id)
                : 1,
            'start_time' => $extracurricular->start_time ? substr((string) $extracurricular->start_time, 0, 5) : '14:30',
            'end_time' => $extracurricular->end_time ? substr((string) $extracurricular->end_time, 0, 5) : '16:30',
            'location' => $extracurricular->location ?? '',
        ]);
    }

    /**
     * @return Collection<int, ExtracurricularMember>
     */
    protected function loadActiveMembers(int $extracurricularId)
    {
        return ExtracurricularMember::query()
            ->with(['student.classroom'])
            ->where('extracurricular_id', $extracurricularId)
            ->where('is_active', true)
            ->orderByHierarchy()
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateJournalPayload(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            'date' => ['required', 'date'],
            'week_number' => ['nullable', 'integer', 'min:1', 'max:53'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:200'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:120'],
            'topic' => ['required', 'string', 'max:255'],
            'learning_objective' => ['nullable', 'string', 'max:2000'],
            'activities' => ['required', 'string', 'max:5000'],
            'evaluation' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'follow_up' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'submit_mode' => ['nullable', Rule::in(['draft', 'submit'])],
            'attendance' => ['nullable', 'array'],
            'attendance.*' => ['nullable', Rule::in(['H', 'S', 'I', 'A'])],
        ];

        if (! $isUpdate) {
            $rules['extracurricular_id'] = ['required', 'exists:extracurriculars,id'];
        }

        return $request->validate($rules);
    }

    /**
     * Store only non-Hadir (S/I/A) attendances cleanly.
     *
     * @param  array<int|string, mixed>  $attendanceMap
     */
    protected function syncSparseAttendances(ExtracurricularJournal $journal, array $attendanceMap): void
    {
        $journal->attendances()->delete();

        $validNonHadir = [
            AttendanceStatus::Sakit->value,
            AttendanceStatus::Izin->value,
            AttendanceStatus::Alpa->value,
        ];

        $memberStudentIds = ExtracurricularMember::query()
            ->where('extracurricular_id', $journal->extracurricular_id)
            ->pluck('student_id')
            ->flip();

        foreach ($attendanceMap as $studentId => $status) {
            $sid = (int) $studentId;
            $code = strtoupper((string) $status);
            if (! $memberStudentIds->has($sid) || ! in_array($code, $validNonHadir, true)) {
                continue;
            }

            ExtracurricularAttendance::query()->create([
                'extracurricular_journal_id' => $journal->id,
                'student_id' => $sid,
                'status' => $code,
            ]);
        }
    }
}
