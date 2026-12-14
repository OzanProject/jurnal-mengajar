<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExtracurricularCategory;
use App\Enums\UserRole;
use App\Exports\TemplateArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\ExtracurricularMembersImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMember;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExtracurricularController extends Controller
{
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active();
        $academicYears = AcademicYear::query()->orderByDesc('is_active')->orderByDesc('name')->get();
        $selectedYearId = $request->integer('academic_year_id', $activeYear?->id ?? 0);
        $categoryFilter = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));

        $extracurriculars = Extracurricular::query()
            ->with(['coach', 'coaches', 'academicYear'])
            ->withCount(['activeMembers', 'journals'])
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($categoryFilter !== '', fn ($q) => $q->where('category', $categoryFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $internalTeachers = User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $externalCoaches = User::query()
            ->where('role', UserRole::Pembina)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $categories = ExtracurricularCategory::cases();
        $days = Extracurricular::DAY_NAMES;

        return view('admin.extracurriculars.index', compact(
            'extracurriculars',
            'academicYears',
            'activeYear',
            'selectedYearId',
            'categoryFilter',
            'search',
            'internalTeachers',
            'externalCoaches',
            'categories',
            'days'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('extracurriculars', 'code')->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(ExtracurricularCategory::class)],
            'coach_id' => ['nullable', 'exists:users,id'],
            'coach_ids' => ['nullable', 'array'],
            'coach_ids.*' => ['integer', 'exists:users,id'],
            'external_coach_name' => ['nullable', 'string', 'max:120'],
            'schedule_day' => ['nullable', 'integer', 'between:1,7'],
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_with:start_time', 'date_format:H:i', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $coachIds = $this->resolveCoachIds($validated);

        $ekskul = Extracurricular::query()->create([
            'academic_year_id' => $validated['academic_year_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'coach_id' => $coachIds[0] ?? null,
            'external_coach_name' => isset($validated['external_coach_name']) && trim((string) $validated['external_coach_name']) !== '' ? trim((string) $validated['external_coach_name']) : null,
            'schedule_day' => $validated['schedule_day'] ?? null,
            'start_time' => ! empty($validated['start_time']) ? $validated['start_time'].':00' : null,
            'end_time' => ! empty($validated['end_time']) ? $validated['end_time'].':00' : null,
            'location' => isset($validated['location']) && trim((string) $validated['location']) !== '' ? trim((string) $validated['location']) : null,
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncExtracurricularCoaches($ekskul, $coachIds);

        return redirect()
            ->route('admin.extracurriculars.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Kegiatan ekstrakurikuler berhasil ditambahkan.');
    }

    public function update(Request $request, Extracurricular $extracurricular): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('extracurriculars', 'code')
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->ignore($extracurricular->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(ExtracurricularCategory::class)],
            'coach_id' => ['nullable', 'exists:users,id'],
            'coach_ids' => ['nullable', 'array'],
            'coach_ids.*' => ['integer', 'exists:users,id'],
            'external_coach_name' => ['nullable', 'string', 'max:120'],
            'schedule_day' => ['nullable', 'integer', 'between:1,7'],
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_with:start_time', 'date_format:H:i', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $coachIds = $this->resolveCoachIds($validated);

        $extracurricular->update([
            'academic_year_id' => $validated['academic_year_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'coach_id' => $coachIds[0] ?? null,
            'external_coach_name' => isset($validated['external_coach_name']) && trim((string) $validated['external_coach_name']) !== '' ? trim((string) $validated['external_coach_name']) : null,
            'schedule_day' => $validated['schedule_day'] ?? null,
            'start_time' => ! empty($validated['start_time']) ? $validated['start_time'].':00' : null,
            'end_time' => ! empty($validated['end_time']) ? $validated['end_time'].':00' : null,
            'location' => isset($validated['location']) && trim((string) $validated['location']) !== '' ? trim((string) $validated['location']) : null,
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncExtracurricularCoaches($extracurricular, $coachIds);

        return redirect()
            ->route('admin.extracurriculars.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Data ekstrakurikuler berhasil diperbarui.');
    }

    public function destroy(Extracurricular $extracurricular): RedirectResponse
    {
        $extracurricular->delete();

        return redirect()
            ->route('admin.extracurriculars.index')
            ->with('success', 'Ekstrakurikuler berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:extracurriculars,id'],
        ]);

        $ids = array_map('intval', $validated['ids']);

        if ($validated['action'] === 'activate') {
            $count = Extracurricular::query()->whereIn('id', $ids)->update(['is_active' => true]);

            return redirect()->back()->with('success', "{$count} ekstrakurikuler berhasil diaktifkan secara massal.");
        }

        if ($validated['action'] === 'deactivate') {
            $count = Extracurricular::query()->whereIn('id', $ids)->update(['is_active' => false]);

            return redirect()->back()->with('success', "{$count} ekstrakurikuler berhasil dinonaktifkan secara massal.");
        }

        $deleted = Extracurricular::query()->whereIn('id', $ids)->delete();

        return redirect()->back()->with('success', "{$deleted} ekstrakurikuler berhasil dihapus secara massal.");
    }

    public function members(Request $request, Extracurricular $extracurricular): View
    {
        $extracurricular->load(['coach', 'academicYear']);
        $classroomFilter = $request->integer('classroom_id');
        $search = trim((string) $request->query('q', ''));

        $members = ExtracurricularMember::query()
            ->with(['student.classroom'])
            ->where('extracurricular_id', $extracurricular->id)
            ->orderByDesc('is_active')
            ->orderByHierarchy()
            ->get();

        $existingStudentIds = $members->pluck('student_id')->all();

        $classrooms = Classroom::query()
            ->where('academic_year_id', $extracurricular->academic_year_id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        // Load all available students once so instant live search & class filter keep checkmarks intact across multiple searches.
        $availableStudents = Student::query()
            ->with('classroom')
            ->where('is_active', true)
            ->whereIn('classroom_id', $classrooms->pluck('id'))
            ->when($existingStudentIds !== [], fn ($q) => $q->whereNotIn('id', $existingStudentIds))
            ->orderBy('classroom_id')
            ->orderBy('name')
            ->get();

        $roleTitles = Extracurricular::ROLE_TITLES;

        return view('admin.extracurriculars.members', compact(
            'extracurricular',
            'members',
            'classrooms',
            'availableStudents',
            'classroomFilter',
            'search',
            'roleTitles'
        ));
    }

    public function storeMembers(Request $request, Extracurricular $extracurricular): RedirectResponse
    {
        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'role_title' => ['nullable', 'string', 'max:50'],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa untuk ditambahkan sebagai anggota.',
        ]);

        $roleTitle = trim((string) ($validated['role_title'] ?? '')) ?: 'Anggota';
        $added = 0;

        foreach (array_unique(array_map('intval', $validated['student_ids'])) as $studentId) {
            $member = ExtracurricularMember::query()->firstOrCreate(
                [
                    'extracurricular_id' => $extracurricular->id,
                    'student_id' => $studentId,
                ],
                [
                    'role_title' => $roleTitle,
                    'joined_at' => now()->toDateString(),
                    'is_active' => true,
                ]
            );

            if ($member->wasRecentlyCreated) {
                $added++;
            }
        }

        return redirect()
            ->route('admin.extracurriculars.members', $extracurricular)
            ->with('success', "{$added} siswa berhasil ditambahkan ke ekstrakurikuler {$extracurricular->name}.");
    }

    public function updateMember(Request $request, Extracurricular $extracurricular, ExtracurricularMember $member): RedirectResponse
    {
        abort_unless($member->extracurricular_id === $extracurricular->id, 404);

        $validated = $request->validate([
            'role_title' => ['required', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $member->update([
            'role_title' => trim($validated['role_title']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.extracurriculars.members', $extracurricular)
            ->with('success', 'Peran anggota ekstrakurikuler berhasil diperbarui.');
    }

    public function destroyMember(Extracurricular $extracurricular, ExtracurricularMember $member): RedirectResponse
    {
        abort_unless($member->extracurricular_id === $extracurricular->id, 404);

        $member->delete();

        return redirect()
            ->route('admin.extracurriculars.members', $extracurricular)
            ->with('success', 'Anggota berhasil dikeluarkan dari ekstrakurikuler.');
    }

    public function bulkMembers(Request $request, Extracurricular $extracurricular): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:extracurricular_members,id'],
        ]);

        $deleted = ExtracurricularMember::query()
            ->where('extracurricular_id', $extracurricular->id)
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->delete();

        return redirect()
            ->route('admin.extracurriculars.members', $extracurricular)
            ->with('success', "{$deleted} anggota berhasil dikeluarkan secara massal.");
    }

    public function membersTemplate(Extracurricular $extracurricular): BinaryFileResponse
    {
        $slug = str($extracurricular->name)->slug();

        return Excel::download(
            new TemplateArrayExport(
                ['nisn', 'nama_siswa', 'jabatan'],
                [
                    ['0099887766', 'Ahmad Zaki Ramadhan', 'Ketua / Pratama'],
                    ['0099887767', 'Nadia Putri Aulia', 'Anggota'],
                ]
            ),
            "template-anggota-{$slug}.xlsx"
        );
    }

    public function importMembers(Request $request, Extracurricular $extracurricular): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $import = new ExtracurricularMembersImport(fixedExtracurricular: $extracurricular);
        Excel::import($import, $request->file('file'));

        $note = $import->notFoundSamples !== []
            ? ' Catatan: '.implode('; ', $import->notFoundSamples).'.'
            : '';

        return redirect()
            ->route('admin.extracurriculars.members', $extracurricular)
            ->with('success', "Import anggota {$extracurricular->name} selesai: {$import->addedCount} ditambahkan, {$import->updatedCount} diperbarui, {$import->skippedCount} dilewati.{$note}");
    }

    public function allMembersTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new TemplateArrayExport(
                ['nisn', 'nama_siswa', 'ekskul', 'jabatan'],
                [
                    ['0099887766', 'Ahmad Zaki Ramadhan', 'PASKIBRA', 'Ketua / Pratama'],
                    ['0099887767', 'Nadia Putri Aulia', 'PRAMUKA, PMR', 'Anggota'],
                    ['0099887768', 'Rizky Pratama', 'FUTSAL', 'Kapten Tim'],
                ]
            ),
            'template-import-anggota-ekstrakurikuler.xlsx'
        );
    }

    public function importAllMembers(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            return redirect()
                ->route('admin.extracurriculars.index')
                ->with('error', 'Aktifkan Tahun Ajaran terlebih dahulu sebelum melakukan import anggota ekstrakurikuler.');
        }

        $import = new ExtracurricularMembersImport(academicYearId: $activeYear->id);
        Excel::import($import, $request->file('file'));

        $note = $import->notFoundSamples !== []
            ? ' Catatan: '.implode('; ', $import->notFoundSamples).'.'
            : '';

        return redirect()
            ->route('admin.extracurriculars.index')
            ->with('success', "Import massal anggota ekstrakurikuler selesai: {$import->addedCount} keanggotaan ditambahkan, {$import->updatedCount} diperbarui, {$import->skippedCount} baris dilewati.{$note}");
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<int>
     */
    protected function resolveCoachIds(array $validated): array
    {
        $ids = array_map('intval', (array) ($validated['coach_ids'] ?? []));
        if (! empty($validated['coach_id'])) {
            array_unshift($ids, (int) $validated['coach_id']);
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @param  list<int>  $coachIds
     */
    protected function syncExtracurricularCoaches(Extracurricular $extracurricular, array $coachIds): void
    {
        $syncPayload = [];
        foreach ($coachIds as $index => $userId) {
            $syncPayload[$userId] = [
                'coach_role' => $index === 0 ? 'Pembina Utama' : 'Pembina Pendamping',
            ];
        }

        $extracurricular->coaches()->sync($syncPayload);
    }
}
