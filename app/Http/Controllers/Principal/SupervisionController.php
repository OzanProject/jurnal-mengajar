<?php

namespace App\Http\Controllers\Principal;

use App\Actions\Journal\VerifyJournalAction;
use App\Enums\JournalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyJournalRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupervisionController extends Controller
{
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active();
        $dateFrom = (string) $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo = (string) $request->query('date_to', now()->toDateString());
        $classroomId = $request->integer('classroom_id');
        $subjectId = $request->integer('subject_id');
        $teacherId = $request->integer('teacher_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $journals = TeachingJournal::query()
            ->with(['teacher', 'classroom', 'subject', 'attendances', 'verifier'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('date', '<=', $dateTo))
            ->when($classroomId > 0, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($subjectId > 0, fn ($q) => $q->where('subject_id', $subjectId))
            ->when($teacherId > 0, fn ($q) => $q->where('teacher_id', $teacherId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('date')
            ->orderByDesc('start_period')
            ->paginate(20)
            ->withQueryString();

        $classrooms = Classroom::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('name')
            ->get();
        $subjects = Subject::query()->orderBy('name')->get();
        $teachers = User::query()->where('role', UserRole::Guru)->orderBy('name')->get();
        $statuses = JournalStatus::cases();

        return view('principal.supervision.index', compact(
            'journals',
            'classrooms',
            'subjects',
            'teachers',
            'statuses',
            'dateFrom',
            'dateTo',
            'classroomId',
            'subjectId',
            'teacherId',
            'statusFilter'
        ));
    }

    public function show(TeachingJournal $journal): View
    {
        Gate::authorize('view', $journal);

        $journal->load(['teacher', 'classroom', 'subject', 'verifier', 'attendances.student', 'schedule']);
        $summary = $journal->attendanceSummary();

        return view('principal.supervision.show', compact('journal', 'summary'));
    }

    public function verify(VerifyJournalRequest $request, TeachingJournal $journal, VerifyJournalAction $action): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['action'] === 'verify') {
            Gate::authorize('verify', $journal);
            $action->approve($journal, $request->user());

            return redirect()
                ->route('kepsek.supervision.show', $journal)
                ->with('success', 'Jurnal berhasil diverifikasi (ACC) dan dikunci.');
        }

        Gate::authorize('requestRevision', $journal);
        $action->requestRevision($journal, $request->user(), (string) $validated['principal_note']);

        return redirect()
            ->route('kepsek.supervision.show', $journal)
            ->with('success', 'Permintaan revisi telah dikirim dan notifikasi WhatsApp dimasukkan ke antrean.');
    }

    public function bulkVerify(Request $request, VerifyJournalAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'journal_ids' => ['required', 'array', 'min:1'],
            'journal_ids.*' => ['integer', 'exists:teaching_journals,id'],
        ]);

        $approvedCount = $action->bulkApprove(
            array_map('intval', $validated['journal_ids']),
            $request->user()
        );

        return redirect()
            ->route('kepsek.supervision.index')
            ->with('success', "{$approvedCount} jurnal berhasil diverifikasi (ACC) secara massal.");
    }

    public function bulkRevision(Request $request, VerifyJournalAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'journal_ids' => ['required', 'array', 'min:1'],
            'journal_ids.*' => ['integer', 'exists:teaching_journals,id'],
            'principal_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'principal_note.required' => 'Catatan revisi wajib diisi saat meminta revisi massal.',
        ]);

        $revisedCount = $action->bulkRequestRevision(
            array_map('intval', $validated['journal_ids']),
            $request->user(),
            (string) $validated['principal_note']
        );

        return redirect()
            ->route('kepsek.supervision.index')
            ->with('success', "{$revisedCount} jurnal dikembalikan untuk revisi secara massal.");
    }
}
