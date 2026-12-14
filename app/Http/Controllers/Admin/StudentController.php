<?php

namespace App\Http\Controllers\Admin;

use App\Exports\TemplateArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    /**
     * @var list<int|string>
     */
    public const ALLOWED_PER_PAGE = [10, 20, 25, 50, 100, 'all'];

    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active();
        $classroomId = $request->integer('classroom_id');
        $search = trim((string) $request->query('q', ''));
        $genderFilter = strtoupper(trim((string) $request->query('gender', '')));
        $statusFilter = strtolower(trim((string) $request->query('status', '')));

        $rawPerPage = strtolower(trim((string) $request->query('per_page', '25')));
        $perPageOption = in_array($rawPerPage, ['10', '20', '25', '50', '100', 'all'], true)
            ? $rawPerPage
            : '25';

        $classrooms = Classroom::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $query = Student::query()
            ->with('classroom')
            ->when($classroomId > 0, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when(in_array($genderFilter, ['L', 'P'], true), fn ($q) => $q->where('gender', $genderFilter))
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            })
            ->orderBy('classroom_id')
            ->orderBy('name');

        $perPageLimit = $perPageOption === 'all'
            ? max(1, min(2000, (clone $query)->count()))
            : (int) $perPageOption;

        $students = $query
            ->paginate($perPageLimit)
            ->withQueryString();

        $perPageOptions = self::ALLOWED_PER_PAGE;

        return view('admin.students.index', compact(
            'students',
            'classrooms',
            'classroomId',
            'search',
            'genderFilter',
            'statusFilter',
            'perPageOption',
            'perPageOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'nisn' => ['required', 'string', 'max:20', 'unique:students,nisn'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Student::query()->create([
            'classroom_id' => $validated['classroom_id'],
            'nisn' => trim($validated['nisn']),
            'name' => trim($validated['name']),
            'gender' => $validated['gender'],
            'parent_phone' => $validated['parent_phone'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.students.index', ['classroom_id' => $validated['classroom_id']])
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'nisn' => ['required', 'string', 'max:20', Rule::unique('students', 'nisn')->ignore($student->id)],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $student->update([
            'classroom_id' => $validated['classroom_id'],
            'nisn' => trim($validated['nisn']),
            'name' => trim($validated['name']),
            'gender' => $validated['gender'],
            'parent_phone' => $validated['parent_phone'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.students.index', ['classroom_id' => $validated['classroom_id']])
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete', 'activate', 'deactivate', 'move_classroom'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:students,id'],
            'target_classroom_id' => ['nullable', 'required_if:action,move_classroom', 'integer', 'exists:classrooms,id'],
        ]);

        $ids = array_map('intval', $validated['ids']);

        if ($validated['action'] === 'delete') {
            $deleted = Student::query()->whereIn('id', $ids)->delete();

            return redirect()->back()->with('success', "{$deleted} data siswa berhasil dihapus secara massal.");
        }

        if ($validated['action'] === 'activate') {
            $updated = Student::query()->whereIn('id', $ids)->update(['is_active' => true]);

            return redirect()->back()->with('success', "{$updated} siswa berhasil diaktifkan secara massal.");
        }

        if ($validated['action'] === 'deactivate') {
            $updated = Student::query()->whereIn('id', $ids)->update(['is_active' => false]);

            return redirect()->back()->with('success', "{$updated} siswa berhasil dinonaktifkan secara massal.");
        }

        $targetClassroom = Classroom::query()->findOrFail((int) $validated['target_classroom_id']);
        $moved = Student::query()->whereIn('id', $ids)->update(['classroom_id' => $targetClassroom->id]);

        return redirect()->back()->with('success', "{$moved} siswa berhasil dipindahkan ke kelas {$targetClassroom->name}.");
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'default_classroom_id' => ['nullable', 'exists:classrooms,id'],
        ]);

        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            return redirect()
                ->route('admin.students.index')
                ->with('error', 'Aktifkan Tahun Ajaran terlebih dahulu sebelum melakukan import data siswa.');
        }

        $import = new StudentsImport(
            defaultClassroomId: isset($validated['default_classroom_id']) ? (int) $validated['default_classroom_id'] : null,
            academicYearId: $activeYear->id,
        );
        Excel::import($import, $request->file('file'));

        $classroomInfo = $import->createdClassroomsCount > 0
            ? ", {$import->createdClassroomsCount} kelas baru otomatis ditambahkan ke Data Kelas"
            : '';

        return redirect()
            ->route('admin.students.index')
            ->with('success', "Import siswa selesai: {$import->importedCount} siswa berhasil diproses{$classroomInfo}, {$import->skippedCount} baris dilewati.");
    }

    public function template(): BinaryFileResponse
    {
        $export = new TemplateArrayExport(
            ['nisn', 'nama', 'jk', 'kelas', 'tingkat', 'no_wa_ortu'],
            [
                ['0099887766', 'Ahmad Zaki Ramadhan', 'L', 'X-RPL-1', 'X', '081312345678'],
                ['0099887767', 'Nadia Putri Aulia', 'P', 'X-TKJ-1', 'X', '081312345679'],
            ]
        );

        return Excel::download($export, 'template-import-siswa.xlsx');
    }
}
