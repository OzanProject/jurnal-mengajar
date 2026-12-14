<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\DutySchedule;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DutyScheduleController extends Controller
{
    public function index(): View
    {
        $activeYear = AcademicYear::active();
        $days = TeachingSchedule::DAY_NAMES;

        $dutySchedules = DutySchedule::query()
            ->with('teacher')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('day_of_week')
            ->get()
            ->groupBy('day_of_week');

        $teachers = User::query()
            ->whereIn('role', [UserRole::Guru->value, UserRole::Admin->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.duty-schedules.index', compact('activeYear', 'days', 'dutySchedules', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $activeYear = AcademicYear::active();

        if (! $activeYear) {
            return redirect()
                ->route('admin.duty-schedules.index')
                ->with('error', 'Aktifkan Tahun Ajaran terlebih dahulu.');
        }

        if ($request->has('teacher_ids')) {
            $validated = $request->validate([
                'day_of_week' => ['required', 'integer', 'between:1,6'],
                'teacher_ids' => ['required', 'array', 'min:1'],
                'teacher_ids.*' => ['integer', 'exists:users,id'],
                'notes' => ['nullable', 'string', 'max:150'],
            ], [
                'teacher_ids.required' => 'Pilih minimal satu guru / petugas piket.',
            ]);

            $createdCount = 0;
            $skippedCount = 0;

            foreach (array_unique(array_map('intval', $validated['teacher_ids'])) as $teacherId) {
                $exists = DutySchedule::query()
                    ->where('academic_year_id', $activeYear->id)
                    ->where('day_of_week', $validated['day_of_week'])
                    ->where('teacher_id', $teacherId)
                    ->exists();

                if ($exists) {
                    $skippedCount++;

                    continue;
                }

                DutySchedule::query()->create([
                    'academic_year_id' => $activeYear->id,
                    'day_of_week' => $validated['day_of_week'],
                    'teacher_id' => $teacherId,
                    'notes' => $validated['notes'] ?? null,
                ]);
                $createdCount++;
            }

            $extra = $skippedCount > 0 ? " ({$skippedCount} sudah terdaftar pada hari tersebut dilewati)" : '';

            return redirect()
                ->route('admin.duty-schedules.index')
                ->with('success', "{$createdCount} petugas piket harian berhasil ditambahkan{$extra}.");
        }

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'teacher_id' => [
                'required',
                'exists:users,id',
                Rule::unique('duty_schedules', 'teacher_id')
                    ->where('academic_year_id', $activeYear->id)
                    ->where('day_of_week', $request->input('day_of_week')),
            ],
            'notes' => ['nullable', 'string', 'max:150'],
        ], [
            'teacher_id.unique' => 'Guru ini sudah terjadwal piket pada hari tersebut.',
        ]);

        DutySchedule::query()->create([
            'academic_year_id' => $activeYear->id,
            'day_of_week' => $validated['day_of_week'],
            'teacher_id' => $validated['teacher_id'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.duty-schedules.index')
            ->with('success', 'Petugas piket harian berhasil ditambahkan.');
    }

    public function destroy(DutySchedule $dutySchedule): RedirectResponse
    {
        $dutySchedule->delete();

        return redirect()
            ->route('admin.duty-schedules.index')
            ->with('success', 'Petugas piket berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:duty_schedules,id'],
        ]);

        $deleted = DutySchedule::query()
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->delete();

        return redirect()
            ->route('admin.duty-schedules.index')
            ->with('success', "{$deleted} jadwal petugas piket berhasil dihapus secara massal.");
    }
}
