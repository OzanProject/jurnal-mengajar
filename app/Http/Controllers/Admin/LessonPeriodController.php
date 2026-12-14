<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LessonPeriod;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LessonPeriodController extends Controller
{
    public function index(): View
    {
        $periods = LessonPeriod::query()->orderBy('period_number')->get();

        return view('admin.lesson-periods.index', compact('periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_number' => ['required', 'integer', 'min:1', 'max:20', 'unique:lesson_periods,period_number'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'friday_start_time' => ['nullable', 'required_with:friday_end_time', 'date_format:H:i'],
            'friday_end_time' => ['nullable', 'required_with:friday_start_time', 'date_format:H:i', 'after:friday_start_time'],
            'label' => ['nullable', 'string', 'max:50'],
        ]);

        LessonPeriod::query()->create([
            'period_number' => $validated['period_number'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'friday_start_time' => ! empty($validated['friday_start_time']) ? $validated['friday_start_time'].':00' : null,
            'friday_end_time' => ! empty($validated['friday_end_time']) ? $validated['friday_end_time'].':00' : null,
            'label' => $validated['label'] ?: 'Jam ke-'.$validated['period_number'],
        ]);

        return redirect()
            ->route('admin.lesson-periods.index')
            ->with('success', 'Jam pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, LessonPeriod $lessonPeriod): RedirectResponse
    {
        $validated = $request->validate([
            'period_number' => ['required', 'integer', 'min:1', 'max:20', Rule::unique('lesson_periods', 'period_number')->ignore($lessonPeriod->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'friday_start_time' => ['nullable', 'required_with:friday_end_time', 'date_format:H:i'],
            'friday_end_time' => ['nullable', 'required_with:friday_start_time', 'date_format:H:i', 'after:friday_start_time'],
            'label' => ['nullable', 'string', 'max:50'],
        ]);

        $lessonPeriod->update([
            'period_number' => $validated['period_number'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'friday_start_time' => ! empty($validated['friday_start_time']) ? $validated['friday_start_time'].':00' : null,
            'friday_end_time' => ! empty($validated['friday_end_time']) ? $validated['friday_end_time'].':00' : null,
            'label' => $validated['label'] ?: 'Jam ke-'.$validated['period_number'],
        ]);

        return redirect()
            ->route('admin.lesson-periods.index')
            ->with('success', 'Jam pelajaran berhasil diperbarui.');
    }

    public function destroy(LessonPeriod $lessonPeriod): RedirectResponse
    {
        $lessonPeriod->delete();

        return redirect()
            ->route('admin.lesson-periods.index')
            ->with('success', 'Jam pelajaran berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete', 'clear_friday'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:lesson_periods,id'],
        ]);

        $ids = array_map('intval', $validated['ids']);

        if ($validated['action'] === 'clear_friday') {
            $updated = LessonPeriod::query()
                ->whereIn('id', $ids)
                ->update([
                    'friday_start_time' => null,
                    'friday_end_time' => null,
                ]);

            return redirect()
                ->route('admin.lesson-periods.index')
                ->with('success', "Waktu khusus Jumat pada {$updated} slot jam pelajaran berhasil dikosongkan.");
        }

        $deleted = LessonPeriod::query()->whereIn('id', $ids)->delete();

        return redirect()
            ->route('admin.lesson-periods.index')
            ->with('success', "{$deleted} slot jam pelajaran berhasil dihapus secara massal.");
    }

    /**
     * Auto-generate sequential lesson periods with regular breaks and optional Friday custom schedule.
     */
    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:20', 'max:90'],
            'period_count' => ['required', 'integer', 'min:1', 'max:16'],
            'break1_after' => ['nullable', 'integer', 'min:1', 'max:15'],
            'break1_minutes' => ['nullable', 'integer', 'min:5', 'max:90'],
            'break2_after' => ['nullable', 'integer', 'min:1', 'max:15'],
            'break2_minutes' => ['nullable', 'integer', 'min:5', 'max:90'],
            'enable_friday' => ['nullable', 'boolean'],
            'friday_start_time' => ['nullable', 'required_if:enable_friday,1', 'date_format:H:i'],
            'friday_duration_minutes' => ['nullable', 'required_if:enable_friday,1', 'integer', 'min:20', 'max:90'],
            'friday_break_after' => ['nullable', 'integer', 'min:1', 'max:15'],
            'friday_break_minutes' => ['nullable', 'integer', 'min:5', 'max:90'],
            'replace_existing' => ['nullable', 'boolean'],
        ]);

        $count = (int) $validated['period_count'];
        $duration = (int) $validated['duration_minutes'];
        $break1After = isset($validated['break1_after']) ? (int) $validated['break1_after'] : null;
        $break1Mins = isset($validated['break1_minutes']) ? (int) $validated['break1_minutes'] : 0;
        $break2After = isset($validated['break2_after']) ? (int) $validated['break2_after'] : null;
        $break2Mins = isset($validated['break2_minutes']) ? (int) $validated['break2_minutes'] : 0;

        $enableFriday = $request->boolean('enable_friday');
        $fridayDuration = isset($validated['friday_duration_minutes']) ? (int) $validated['friday_duration_minutes'] : $duration;
        $fridayBreakAfter = isset($validated['friday_break_after']) ? (int) $validated['friday_break_after'] : null;
        $fridayBreakMins = isset($validated['friday_break_minutes']) ? (int) $validated['friday_break_minutes'] : 0;
        $replaceExisting = $request->boolean('replace_existing', true);

        DB::transaction(function () use (
            $validated,
            $count,
            $duration,
            $break1After,
            $break1Mins,
            $break2After,
            $break2Mins,
            $enableFriday,
            $fridayDuration,
            $fridayBreakAfter,
            $fridayBreakMins,
            $replaceExisting
        ): void {
            $cursor = Carbon::createFromFormat('H:i', $validated['start_time']);
            $fridayCursor = $enableFriday
                ? Carbon::createFromFormat('H:i', (string) $validated['friday_start_time'])
                : null;

            for ($p = 1; $p <= $count; $p++) {
                $slotStart = $cursor->copy();
                $slotEnd = $cursor->copy()->addMinutes($duration);
                $cursor = $slotEnd->copy();

                $friStartStr = null;
                $friEndStr = null;
                if ($fridayCursor !== null) {
                    $fStart = $fridayCursor->copy();
                    $fEnd = $fridayCursor->copy()->addMinutes($fridayDuration);
                    $friStartStr = $fStart->format('H:i:00');
                    $friEndStr = $fEnd->format('H:i:00');
                    $fridayCursor = $fEnd->copy();
                }

                LessonPeriod::query()->updateOrCreate(
                    ['period_number' => $p],
                    [
                        'start_time' => $slotStart->format('H:i:00'),
                        'end_time' => $slotEnd->format('H:i:00'),
                        'friday_start_time' => $friStartStr,
                        'friday_end_time' => $friEndStr,
                        'label' => 'Jam ke-'.$p,
                    ]
                );

                if ($break1After === $p && $break1Mins > 0) {
                    $cursor->addMinutes($break1Mins);
                }
                if ($break2After === $p && $break2Mins > 0) {
                    $cursor->addMinutes($break2Mins);
                }
                if ($fridayCursor !== null && $fridayBreakAfter === $p && $fridayBreakMins > 0) {
                    $fridayCursor->addMinutes($fridayBreakMins);
                }
            }

            if ($replaceExisting) {
                LessonPeriod::query()->where('period_number', '>', $count)->delete();
            }
        });

        $fridayNote = $enableFriday ? ' beserta jadwal khusus hari Jumat' : '';

        return redirect()
            ->route('admin.lesson-periods.index')
            ->with('success', "Berhasil generate {$count} slot jam pelajaran ({$duration} menit/JP) lengkap dengan jeda istirahat{$fridayNote}.");
    }
}
