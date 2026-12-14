<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active();
        $academicYears = AcademicYear::query()->orderByDesc('is_active')->orderByDesc('name')->get();
        $selectedYearId = $request->integer('academic_year_id', $activeYear?->id ?? 0);

        $classrooms = Classroom::query()
            ->with(['academicYear', 'homeroomTeacher'])
            ->withCount([
                'activeStudents',
                'activeStudents as male_students_count' => fn ($q) => $q->where('gender', 'L'),
                'activeStudents as female_students_count' => fn ($q) => $q->where('gender', 'P'),
            ])
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $allClassroomIds = Classroom::query()
            ->when($selectedYearId > 0, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->pluck('id');

        $genderTotals = Student::query()
            ->whereIn('classroom_id', $allClassroomIds)
            ->where('is_active', true)
            ->selectRaw("SUM(CASE WHEN gender = 'L' THEN 1 ELSE 0 END) as male, SUM(CASE WHEN gender = 'P' THEN 1 ELSE 0 END) as female, COUNT(*) as total")
            ->first();

        $totals = [
            'classrooms' => $allClassroomIds->count(),
            'male' => (int) ($genderTotals?->male ?? 0),
            'female' => (int) ($genderTotals?->female ?? 0),
            'total' => (int) ($genderTotals?->total ?? 0),
        ];

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.classrooms.index', compact(
            'classrooms',
            'academicYears',
            'selectedYearId',
            'teachers',
            'activeYear',
            'totals'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms', 'name')->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'grade_level' => ['required', 'string', 'max:10'],
            'homeroom_teacher_id' => ['nullable', 'exists:users,id'],
        ]);

        Classroom::query()->create($validated);

        return redirect()
            ->route('admin.classrooms.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms', 'name')
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->ignore($classroom->id),
            ],
            'grade_level' => ['required', 'string', 'max:10'],
            'homeroom_teacher_id' => ['nullable', 'exists:users,id'],
        ]);

        $classroom->update($validated);

        return redirect()
            ->route('admin.classrooms.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        $classroom->delete();

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:classrooms,id'],
        ]);

        $deleted = Classroom::query()
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->delete();

        return redirect()
            ->back()
            ->with('success', "{$deleted} kelas / rombel berhasil dihapus secara massal.");
    }
}
