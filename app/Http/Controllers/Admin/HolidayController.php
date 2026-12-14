<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(): View
    {
        $activeYear = AcademicYear::active();
        $academicYears = AcademicYear::query()->orderByDesc('is_active')->orderByDesc('name')->get();
        $holidays = Holiday::query()
            ->with('academicYear')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('date')
            ->paginate(20);

        return view('admin.holidays.index', compact('holidays', 'activeYear', 'academicYears'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'date' => [
                'required',
                'date',
                Rule::unique('holidays', 'date')->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'name' => ['required', 'string', 'max:150'],
        ]);

        Holiday::query()->create($validated);

        return redirect()
            ->route('admin.holidays.index')
            ->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return redirect()
            ->route('admin.holidays.index')
            ->with('success', 'Hari libur berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:holidays,id'],
        ]);

        $deleted = Holiday::query()
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->delete();

        return redirect()
            ->back()
            ->with('success', "{$deleted} hari libur berhasil dihapus secara massal.");
    }
}
