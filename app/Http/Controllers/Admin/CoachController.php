<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exports\TemplateArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\CoachesImport;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CoachController extends Controller
{
    /**
     * @var list<int|string>
     */
    public const ALLOWED_PER_PAGE = [10, 20, 25, 50, 100, 'all'];

    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active();
        $search = trim((string) $request->query('q', ''));
        $statusFilter = strtolower(trim((string) $request->query('status', '')));
        $rawPerPage = strtolower(trim((string) $request->query('per_page', '20')));
        $perPageOption = in_array($rawPerPage, ['10', '20', '25', '50', '100', 'all'], true)
            ? $rawPerPage
            : '20';

        $activeExtracurriculars = Extracurricular::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('name')
            ->get();

        $query = User::query()
            ->where('role', UserRole::Pembina)
            ->with(['coachedExtracurriculars' => fn ($q) => $q->when($activeYear, fn ($sub) => $sub->where('academic_year_id', $activeYear->id))])
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('coach_institution', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');

        $perPageLimit = $perPageOption === 'all'
            ? max(1, min(1000, (clone $query)->count()))
            : (int) $perPageOption;

        $externalCoaches = $query
            ->paginate($perPageLimit)
            ->withQueryString();

        // Also show internal teachers currently assigned as extracurricular coaches (read-only summary).
        $internalTeacherCoaches = User::query()
            ->where('role', UserRole::Guru)
            ->whereHas('coachedExtracurriculars', fn ($q) => $q->when($activeYear, fn ($sub) => $sub->where('academic_year_id', $activeYear->id)))
            ->with(['coachedExtracurriculars' => fn ($q) => $q->when($activeYear, fn ($sub) => $sub->where('academic_year_id', $activeYear->id))])
            ->orderBy('name')
            ->get();

        $perPageOptions = self::ALLOWED_PER_PAGE;

        return view('admin.coaches.index', compact(
            'externalCoaches',
            'internalTeacherCoaches',
            'activeExtracurriculars',
            'activeYear',
            'search',
            'statusFilter',
            'perPageOption',
            'perPageOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'coach_institution' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
            'extracurricular_ids' => ['nullable', 'array'],
            'extracurricular_ids.*' => ['integer', 'exists:extracurriculars,id'],
        ]);

        $coach = User::query()->create([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'coach_institution' => isset($validated['coach_institution']) && trim((string) $validated['coach_institution']) !== '' ? trim((string) $validated['coach_institution']) : null,
            'role' => UserRole::Pembina,
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncCoachAssignments($coach, array_map('intval', (array) ($validated['extracurricular_ids'] ?? [])));

        return redirect()
            ->route('admin.coaches.index')
            ->with('success', 'Akun Pembina Ekskul (eksternal) berhasil ditambahkan.');
    }

    public function update(Request $request, User $coach): RedirectResponse
    {
        abort_unless($coach->role === UserRole::Pembina, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($coach->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'coach_institution' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
            'extracurricular_ids' => ['nullable', 'array'],
            'extracurricular_ids.*' => ['integer', 'exists:extracurriculars,id'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'coach_institution' => isset($validated['coach_institution']) && trim((string) $validated['coach_institution']) !== '' ? trim((string) $validated['coach_institution']) : null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $coach->update($payload);
        $this->syncCoachAssignments($coach, array_map('intval', (array) ($validated['extracurricular_ids'] ?? [])));

        return redirect()
            ->route('admin.coaches.index')
            ->with('success', 'Data Pembina Ekskul berhasil diperbarui.');
    }

    public function destroy(User $coach): RedirectResponse
    {
        abort_unless($coach->role === UserRole::Pembina, 404);

        $coach->delete();

        return redirect()
            ->route('admin.coaches.index')
            ->with('success', 'Akun Pembina Ekskul berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $scoped = User::query()
            ->where('role', UserRole::Pembina)
            ->whereIn('id', array_map('intval', $validated['ids']));

        if ($validated['action'] === 'activate') {
            $count = $scoped->update(['is_active' => true]);

            return redirect()->back()->with('success', "{$count} akun Pembina Ekskul berhasil diaktifkan.");
        }

        if ($validated['action'] === 'deactivate') {
            $count = $scoped->update(['is_active' => false]);

            return redirect()->back()->with('success', "{$count} akun Pembina Ekskul berhasil dinonaktifkan.");
        }

        $deleted = $scoped->delete();

        return redirect()->back()->with('success', "{$deleted} akun Pembina Ekskul berhasil dihapus secara massal.");
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $import = new CoachesImport(AcademicYear::active()?->id);
        Excel::import($import, $request->file('file'));

        return redirect()
            ->route('admin.coaches.index')
            ->with('success', "Import Pembina Ekskul selesai: {$import->importedCount} data diproses, {$import->skippedCount} baris dilewati.");
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(
            new TemplateArrayExport(
                ['nama', 'email', 'no_wa', 'instansi', 'ekskul', 'password'],
                [
                    ['Ahmad Fauzan (Pelatih Futsal)', 'pelatih.futsal@sekolah.sch.id', '081234567801', 'Klub Futsal Cianjur', 'FUTSAL', 'password123'],
                    ['Siti Rahmawati (PPI)', 'pelatih.paskibra@sekolah.sch.id', '081234567802', 'Purna Paskibraka Indonesia', 'PASKIBRA', 'password123'],
                    ['Dedi Kurniawan (PMI)', 'pelatih.pmr@sekolah.sch.id', '081234567803', 'PMI Kabupaten Cianjur', 'PMR', 'password123'],
                ]
            ),
            'template-import-pembina-ekskul.xlsx'
        );
    }

    /**
     * @param  list<int>  $extracurricularIds
     */
    protected function syncCoachAssignments(User $coach, array $extracurricularIds): void
    {
        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            return;
        }

        $yearEkskulIds = Extracurricular::query()
            ->where('academic_year_id', $activeYear->id)
            ->pluck('id')
            ->all();

        $validIds = array_values(array_intersect($extracurricularIds, $yearEkskulIds));

        // Detach only within active academic year, then attach selected ones.
        if ($yearEkskulIds !== []) {
            $coach->coachedExtracurriculars()->detach($yearEkskulIds);
        }

        $pivotPayload = [];
        foreach ($validIds as $eid) {
            $pivotPayload[$eid] = ['coach_role' => 'Pembina Eksternal'];
        }
        if ($pivotPayload !== []) {
            $coach->coachedExtracurriculars()->attach($pivotPayload);
        }

        // Keep legacy coach_id filled when an extracurricular had no primary coach yet.
        foreach ($validIds as $eid) {
            Extracurricular::query()
                ->where('id', $eid)
                ->whereNull('coach_id')
                ->update(['coach_id' => $coach->id]);
        }
    }
}
