<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exports\TemplateArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\TeachersImport;
use App\Models\AcademicYear;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherController extends Controller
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

        $query = User::query()
            ->where('role', UserRole::Guru)
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('teacher_code', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN teacher_code IS NULL OR teacher_code = '' THEN 1 ELSE 0 END")
            ->orderByRaw('LENGTH(teacher_code)')
            ->orderBy('teacher_code')
            ->orderBy('name');

        $perPageLimit = $perPageOption === 'all'
            ? max(1, min(1000, (clone $query)->count()))
            : (int) $perPageOption;

        $teachers = $query->paginate($perPageLimit)->withQueryString();
        $perPageOptions = self::ALLOWED_PER_PAGE;

        $weeklyJpByTeacher = TeachingSchedule::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->selectRaw('teacher_id, SUM(end_period - start_period + 1) as total_jp')
            ->groupBy('teacher_id')
            ->pluck('total_jp', 'teacher_id')
            ->map(fn ($v): int => (int) $v);

        $totalSchoolJp = (int) $weeklyJpByTeacher->sum();

        return view('admin.teachers.index', compact(
            'teachers',
            'activeYear',
            'weeklyJpByTeacher',
            'totalSchoolJp',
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
            'teacher_code' => ['nullable', 'string', 'max:15', 'unique:users,teacher_code'],
            'nip' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'teacher_code' => isset($validated['teacher_code']) && trim((string) $validated['teacher_code']) !== '' ? strtoupper(trim((string) $validated['teacher_code'])) : null,
            'nip' => $validated['nip'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => UserRole::Guru,
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function update(Request $request, User $teacher): RedirectResponse
    {
        abort_unless($teacher->role === UserRole::Guru, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'teacher_code' => ['nullable', 'string', 'max:15', Rule::unique('users', 'teacher_code')->ignore($teacher->id)],
            'nip' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'teacher_code' => isset($validated['teacher_code']) && trim((string) $validated['teacher_code']) !== '' ? strtoupper(trim((string) $validated['teacher_code'])) : null,
            'nip' => $validated['nip'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $teacher->update($payload);

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(User $teacher): RedirectResponse
    {
        abort_unless($teacher->role === UserRole::Guru, 404);

        $teacher->delete();

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete', 'activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $ids = array_map('intval', $validated['ids']);
        $scoped = User::query()->where('role', UserRole::Guru)->whereIn('id', $ids);

        if ($validated['action'] === 'delete') {
            $deleted = $scoped->delete();

            return redirect()->back()->with('success', "{$deleted} data guru berhasil dihapus secara massal.");
        }

        if ($validated['action'] === 'activate') {
            $updated = $scoped->update(['is_active' => true]);

            return redirect()->back()->with('success', "{$updated} akun guru berhasil diaktifkan secara massal.");
        }

        $updated = $scoped->update(['is_active' => false]);

        return redirect()->back()->with('success', "{$updated} akun guru berhasil dinonaktifkan secara massal.");
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $import = new TeachersImport;
        Excel::import($import, $request->file('file'));

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', "Import guru selesai: {$import->importedCount} data berhasil diproses, {$import->skippedCount} baris dilewati.");
    }

    public function template(): BinaryFileResponse
    {
        $export = new TemplateArrayExport(
            ['kode', 'nama', 'nip', 'email', 'no_wa', 'password'],
            [
                ['1', 'Nurjanah, S.Pd.', '198803122014022001', 'nurjanah@sekolah.sch.id', '081234567890', 'password123'],
            ]
        );

        return Excel::download($export, 'template-import-guru.xlsx');
    }
}
