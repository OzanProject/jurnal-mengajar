<?php

namespace App\Http\Controllers\Principal;

use App\Enums\JournalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularJournal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExtracurricularSupervisionController extends Controller
{
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active();
        $dateFrom = (string) $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo = (string) $request->query('date_to', now()->toDateString());
        $extracurricularId = $request->integer('extracurricular_id');
        $coachId = $request->integer('coach_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $journals = ExtracurricularJournal::query()
            ->with(['extracurricular', 'coach', 'attendances', 'verifier'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('date', '<=', $dateTo))
            ->when($extracurricularId > 0, fn ($q) => $q->where('extracurricular_id', $extracurricularId))
            ->when($coachId > 0, fn ($q) => $q->where('coach_id', $coachId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $extracurriculars = Extracurricular::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('name')
            ->get();

        $coaches = User::query()
            ->whereIn('role', [UserRole::Guru->value, UserRole::Pembina->value, UserRole::Admin->value])
            ->orderBy('name')
            ->get();

        $statuses = JournalStatus::cases();

        return view('principal.extracurricular-supervision.index', compact(
            'journals',
            'extracurriculars',
            'coaches',
            'statuses',
            'dateFrom',
            'dateTo',
            'extracurricularId',
            'coachId',
            'statusFilter'
        ));
    }

    public function show(ExtracurricularJournal $extracurricularJournal): View
    {
        Gate::authorize('view', $extracurricularJournal);

        $extracurricularJournal->load(['extracurricular', 'coach', 'verifier', 'attendances.student.classroom']);
        $summary = $extracurricularJournal->attendanceSummary();

        return view('principal.extracurricular-supervision.show', [
            'journal' => $extracurricularJournal,
            'summary' => $summary,
        ]);
    }

    public function verify(Request $request, ExtracurricularJournal $extracurricularJournal): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['verify', 'revision'])],
            'principal_note' => ['nullable', 'required_if:action,revision', 'string', 'min:5', 'max:1000'],
        ]);

        if ($validated['action'] === 'verify') {
            Gate::authorize('verify', $extracurricularJournal);
            $extracurricularJournal->update([
                'status' => JournalStatus::Verified,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            return redirect()
                ->route('kepsek.extracurricular-supervision.show', $extracurricularJournal)
                ->with('success', 'Jurnal ekstrakurikuler berhasil diverifikasi (ACC) dan dikunci.');
        }

        Gate::authorize('requestRevision', $extracurricularJournal);
        $extracurricularJournal->update([
            'status' => JournalStatus::Revision,
            'principal_note' => trim((string) $validated['principal_note']),
            'verified_by' => null,
            'verified_at' => null,
        ]);

        return redirect()
            ->route('kepsek.extracurricular-supervision.show', $extracurricularJournal)
            ->with('success', 'Permintaan revisi jurnal ekstrakurikuler berhasil dikirim ke pembina.');
    }

    public function bulkVerify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'journal_ids' => ['required', 'array', 'min:1'],
            'journal_ids.*' => ['integer', 'exists:extracurricular_journals,id'],
        ]);

        $count = ExtracurricularJournal::query()
            ->whereIn('id', array_map('intval', $validated['journal_ids']))
            ->where('status', JournalStatus::Submitted)
            ->update([
                'status' => JournalStatus::Verified->value,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

        return redirect()
            ->route('kepsek.extracurricular-supervision.index')
            ->with('success', "{$count} jurnal ekstrakurikuler berhasil diverifikasi (ACC) secara massal.");
    }

    public function bulkRevision(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'journal_ids' => ['required', 'array', 'min:1'],
            'journal_ids.*' => ['integer', 'exists:extracurricular_journals,id'],
            'principal_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'principal_note.required' => 'Catatan revisi wajib diisi saat meminta revisi massal.',
        ]);

        $count = ExtracurricularJournal::query()
            ->whereIn('id', array_map('intval', $validated['journal_ids']))
            ->where('status', JournalStatus::Submitted)
            ->update([
                'status' => JournalStatus::Revision->value,
                'principal_note' => trim((string) $validated['principal_note']),
                'verified_by' => null,
                'verified_at' => null,
            ]);

        return redirect()
            ->route('kepsek.extracurricular-supervision.index')
            ->with('success', "{$count} jurnal ekstrakurikuler dikembalikan untuk revisi secara massal.");
    }
}
