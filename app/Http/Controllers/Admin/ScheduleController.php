<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exports\TemplateArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\SchedulesImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\LessonPeriod;
use App\Models\SchoolSetting;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Services\ScheduleMatrixService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ScheduleController extends Controller
{
    /**
     * @var list<int|string>
     */
    public const ALLOWED_PER_PAGE = [10, 20, 25, 50, 100, 'all'];

    public function index(Request $request, ScheduleMatrixService $matrixService): View
    {
        $activeYear = AcademicYear::active();
        $viewMode = $request->query('view') === 'matrix' ? 'matrix' : 'list';
        $dayFilter = $request->integer('day_of_week');
        $teacherFilter = $request->integer('teacher_id');
        $classroomFilter = $request->integer('classroom_id');
        $subjectFilter = $request->integer('subject_id');
        $search = trim((string) $request->query('q', ''));

        $rawPerPage = strtolower(trim((string) $request->query('per_page', '25')));
        $perPageOption = in_array($rawPerPage, ['10', '20', '25', '50', '100', 'all'], true)
            ? $rawPerPage
            : '25';

        $query = TeachingSchedule::query()
            ->with(['teacher', 'subject', 'classroom', 'academicYear'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when($dayFilter > 0, fn ($q) => $q->where('day_of_week', $dayFilter))
            ->when($teacherFilter > 0, fn ($q) => $q->where('teacher_id', $teacherFilter))
            ->when($classroomFilter > 0, fn ($q) => $q->where('classroom_id', $classroomFilter))
            ->when($subjectFilter > 0, fn ($q) => $q->where('subject_id', $subjectFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->whereHas('teacher', fn ($t) => $t->where('name', 'like', "%{$search}%")->orWhere('teacher_code', 'like', "%{$search}%"))
                        ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('classroom', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('day_of_week')
            ->orderBy('start_period')
            ->orderBy('classroom_id');

        $perPageLimit = $perPageOption === 'all'
            ? max(1, min(1000, (clone $query)->count()))
            : (int) $perPageOption;

        $schedules = $query
            ->paginate($perPageLimit)
            ->withQueryString();

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN teacher_code IS NULL OR teacher_code = '' THEN 1 ELSE 0 END")
            ->orderByRaw('LENGTH(teacher_code)')
            ->orderBy('teacher_code')
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()->orderBy('name')->get();
        $classrooms = Classroom::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
        $periods = LessonPeriod::query()->orderBy('period_number')->get();
        $periodMap = $periods->keyBy('period_number');
        $days = TeachingSchedule::DAY_NAMES;
        $perPageOptions = self::ALLOWED_PER_PAGE;

        $matrix = ($viewMode === 'matrix' && $activeYear)
            ? $matrixService->build($activeYear)
            : null;

        return view('admin.schedules.index', compact(
            'schedules',
            'activeYear',
            'viewMode',
            'matrix',
            'teachers',
            'subjects',
            'classrooms',
            'periods',
            'periodMap',
            'days',
            'dayFilter',
            'teacherFilter',
            'classroomFilter',
            'subjectFilter',
            'search',
            'perPageOption',
            'perPageOptions'
        ));
    }

    public function matrixPdf(ScheduleMatrixService $matrixService): Response|RedirectResponse
    {
        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            return redirect()
                ->route('admin.schedules.index')
                ->with('error', 'Aktifkan Tahun Ajaran terlebih dahulu untuk mencetak matriks jadwal.');
        }

        $setting = SchoolSetting::current();
        $matrix = $matrixService->build($activeYear);
        $pdfAssets = $setting->pdfAssets();

        $pdf = Pdf::loadView('reports.pdf.schedule-matrix', compact(
            'setting',
            'activeYear',
            'matrix',
            'pdfAssets'
        ))->setPaper('a4', 'landscape');

        return $pdf->stream('jadwal-sistem-blok-'.str($activeYear->name)->slug().'.pdf')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function store(Request $request): RedirectResponse
    {
        $activeYear = AcademicYear::active();

        if (! $activeYear) {
            return redirect()
                ->route('admin.schedules.index')
                ->with('error', 'Aktifkan Tahun Ajaran terlebih dahulu sebelum membuat jadwal.');
        }

        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:users,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'start_period' => ['required', 'integer', 'min:1', 'max:20'],
            'end_period' => ['required', 'integer', 'gte:start_period', 'max:20'],
        ]);

        if ($this->hasConflict($activeYear->id, $validated)) {
            return redirect()
                ->route('admin.schedules.index')
                ->withInput()
                ->with('error', 'Bentrok jadwal terdeteksi: Guru atau Kelas sudah memiliki jadwal pada hari dan rentang jam tersebut.');
        }

        TeachingSchedule::query()->create([
            'academic_year_id' => $activeYear->id,
            ...$validated,
        ]);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal mengajar berhasil ditambahkan.');
    }

    public function update(Request $request, TeachingSchedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:users,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'start_period' => ['required', 'integer', 'min:1', 'max:20'],
            'end_period' => ['required', 'integer', 'gte:start_period', 'max:20'],
        ]);

        if ($this->hasConflict($schedule->academic_year_id, $validated, $schedule->id)) {
            return redirect()
                ->route('admin.schedules.index')
                ->with('error', 'Bentrok jadwal terdeteksi pada guru atau kelas untuk hari dan rentang jam tersebut.');
        }

        $schedule->update($validated);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal mengajar berhasil diperbarui.');
    }

    public function destroy(TeachingSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal mengajar berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:teaching_schedules,id'],
        ]);

        $deleted = TeachingSchedule::query()
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->delete();

        return redirect()
            ->back()
            ->with('success', "{$deleted} jadwal mengajar berhasil dihapus secara massal.");
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $import = new SchedulesImport(AcademicYear::active()?->id);
        Excel::import($import, $request->file('file'));

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', "Import jadwal selesai: {$import->importedCount} jadwal ditambahkan, {$import->skippedCount} baris dilewati.");
    }

    public function template(): BinaryFileResponse
    {
        $export = new TemplateArrayExport(
            ['kode_guru', 'email_guru', 'kode_mapel', 'kelas', 'hari', 'jam_mulai', 'jam_selesai'],
            [
                ['1', 'guru1@sekolah.sch.id', 'MTK', 'X-RPL-1', 'Senin', 1, 2],
            ]
        );

        return Excel::download($export, 'template-import-jadwal.xlsx');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function hasConflict(int $academicYearId, array $data, ?int $ignoreId = null): bool
    {
        return TeachingSchedule::query()
            ->where('academic_year_id', $academicYearId)
            ->where('day_of_week', $data['day_of_week'])
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($data): void {
                $q->where('teacher_id', $data['teacher_id'])
                    ->orWhere('classroom_id', $data['classroom_id']);
            })
            ->where('start_period', '<=', $data['end_period'])
            ->where('end_period', '>=', $data['start_period'])
            ->exists();
    }
}
