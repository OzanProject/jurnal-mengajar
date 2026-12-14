<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        $academicYears = AcademicYear::query()
            ->orderByDesc('is_active')
            ->orderByDesc('name')
            ->orderBy('semester')
            ->paginate(15);

        $semesters = Semester::cases();

        return view('admin.academic-years.index', compact('academicYears', 'semesters'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'semester' => [
                'required',
                Rule::enum(Semester::class),
                Rule::unique('academic_years', 'semester')->where('name', $request->input('name')),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $academicYear = AcademicYear::query()->create([
            'name' => $validated['name'],
            'semester' => $validated['semester'],
            'is_active' => false,
        ]);

        if ($request->boolean('is_active') || AcademicYear::active() === null) {
            $academicYear->activate();
        }

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'semester' => [
                'required',
                Rule::enum(Semester::class),
                Rule::unique('academic_years', 'semester')
                    ->where('name', $request->input('name'))
                    ->ignore($academicYear->id),
            ],
        ]);

        $academicYear->update($validated);

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function activate(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->activate();

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', "Tahun ajaran {$academicYear->display_label} kini aktif.");
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_active) {
            return redirect()
                ->route('admin.academic-years.index')
                ->with('error', 'Tahun ajaran yang sedang aktif tidak dapat dihapus.');
        }

        $academicYear->delete();

        return redirect()
            ->route('admin.academic-years.index')
            ->with('success', 'Tahun ajaran berhasil dihapus.');
    }
}
