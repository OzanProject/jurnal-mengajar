<?php

namespace App\Http\Controllers;

use App\Enums\Semester;
use App\Enums\UserRole;
use App\Exports\ExtracurricularAttendanceExport;
use App\Exports\FrequentTruantsExport;
use App\Exports\StudentAttendanceExport;
use App\Exports\TeacherComplianceExport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\ExtracurricularJournal;
use App\Models\LessonPeriod;
use App\Models\SchoolSetting;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Services\ComplianceReportService;
use App\Services\DocumentSignatureService;
use App\Services\ExtracurricularReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ComplianceReportService $complianceService,
        private readonly DocumentSignatureService $signatureService,
        private readonly ExtracurricularReportService $extracurricularReportService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeYear = AcademicYear::active();
        $month = (string) $request->query('month', now()->format('Y-m'));

        $teachers = $user->isGuru()
            ? collect([$user])
            : ($user->isPembina()
                ? collect()
                : User::query()->where('role', UserRole::Guru)->orderBy('name')->get());

        $allowedClassroomIds = $this->resolveAllowedClassroomIds($user, $activeYear);

        $classrooms = Classroom::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereIn('id', $allowedClassroomIds))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()->orderBy('name')->get();
        $lessonPeriods = LessonPeriod::query()->orderBy('period_number')->get();
        $extracurriculars = Extracurricular::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when($user->isGuru() || $user->isPembina(), function ($q) use ($user): void {
                $q->where(function ($sub) use ($user): void {
                    $sub->where('coach_id', $user->id)
                        ->orWhereHas('coaches', fn ($c) => $c->where('users.id', $user->id));
                });
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $datePresets = $this->buildDatePresets($activeYear);

        $hasExplicitDates = $request->filled('truant_date_from') || $request->filled('truant_date_to');
        $truantPreset = (string) $request->query('truant_preset', $hasExplicitDates ? 'custom' : 'this_month');
        if ($truantPreset !== 'custom' && isset($datePresets[$truantPreset])) {
            $truantDateFrom = $datePresets[$truantPreset]['from'];
            $truantDateTo = $datePresets[$truantPreset]['to'];
        } else {
            $truantPreset = 'custom';
            $truantDateFrom = (string) $request->query('truant_date_from', now()->startOfMonth()->toDateString());
            $truantDateTo = (string) $request->query('truant_date_to', now()->toDateString());
        }

        $truantClassroomId = $request->integer('truant_classroom_id') ?: null;
        $truantMinAlpa = max(1, $request->integer('min_alpa', 1));
        $truantPeriodFrom = $request->integer('period_from') ?: null;
        $truantPeriodTo = $request->integer('period_to') ?: null;

        $truants = $activeYear
            ? $this->complianceService->frequentTruants(
                academicYear: $activeYear,
                startDate: Carbon::parse($truantDateFrom),
                endDate: Carbon::parse($truantDateTo),
                classroomId: $truantClassroomId,
                minAlpa: $truantMinAlpa,
                allowedClassroomIds: $allowedClassroomIds,
                periodFrom: $truantPeriodFrom,
                periodTo: $truantPeriodTo,
            )
            : collect();

        $truantSummary = [
            'students' => $truants->count(),
            'critical' => $truants->where('risk_badge', 'text-bg-danger')->count(),
            'total_alpa' => (int) $truants->sum('alpa_sessions'),
        ];

        return view('reports.index', compact(
            'user',
            'activeYear',
            'month',
            'teachers',
            'classrooms',
            'subjects',
            'lessonPeriods',
            'extracurriculars',
            'datePresets',
            'truants',
            'truantSummary',
            'truantPreset',
            'truantDateFrom',
            'truantDateTo',
            'truantClassroomId',
            'truantMinAlpa',
            'truantPeriodFrom',
            'truantPeriodTo',
        ));
    }

    public function teacherMonthlyPdf(Request $request): Response
    {
        $user = $request->user();
        if ($user->isPembina()) {
            abort(403, 'Pembina Ekskul hanya dapat mengakses laporan ekstrakurikuler.');
        }
        $month = (string) $request->query('month', now()->format('Y-m'));
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            $month = now()->format('Y-m');
        }

        $teacherId = $user->isGuru() ? $user->id : $request->integer('teacher_id');
        $teacher = User::query()->findOrFail($teacherId);

        if ($user->isGuru() && $teacher->id !== $user->id) {
            abort(403, 'Guru hanya dapat mencetak jurnal pribadinya sendiri.');
        }

        [$year, $mon] = explode('-', $month);
        $periodDate = Carbon::createFromDate((int) $year, (int) $mon, 1);
        $setting = SchoolSetting::current();
        $activeYear = AcademicYear::active();

        $journals = TeachingJournal::query()
            ->with(['classroom', 'subject', 'attendances.student', 'verifier'])
            ->where('teacher_id', $teacher->id)
            ->whereYear('date', (int) $year)
            ->whereMonth('date', (int) $mon)
            ->orderBy('date')
            ->orderBy('start_period')
            ->get();

        $token = $this->signatureService->generateToken($teacher, $month, $setting);
        $verificationUrl = route('documents.verify', ['token' => $token]);
        $qrCodeDataUri = $this->signatureService->generateQrDataUri($verificationUrl);
        $pdfAssets = $setting->pdfAssets();

        $pdf = Pdf::loadView('reports.pdf.teacher-monthly', [
            'setting' => $setting,
            'activeYear' => $activeYear,
            'teacher' => $teacher,
            'periodLabel' => $periodDate->translatedFormat('F Y'),
            'journals' => $journals,
            'qrCodeDataUri' => $qrCodeDataUri,
            'verificationUrl' => $verificationUrl,
            'pdfAssets' => $pdfAssets,
        ])->setPaper('a4', 'landscape');

        $safeName = str($teacher->name)->slug();

        return $pdf->stream("jurnal-bulanan-{$safeName}-{$month}.pdf")
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function teacherCompliance(Request $request): Response|BinaryFileResponse
    {
        if (! in_array($request->user()->role, [UserRole::Admin, UserRole::Kepsek], true)) {
            abort(403);
        }

        $activeYear = AcademicYear::active() ?? AcademicYear::query()->latest()->firstOrFail();
        $startDate = Carbon::parse((string) $request->query('date_from', now()->startOfMonth()->toDateString()));
        $endDate = Carbon::parse((string) $request->query('date_to', now()->toDateString()));
        $format = (string) $request->query('format', 'pdf');

        $rows = $this->complianceService->teacherCompliance($activeYear, $startDate, $endDate);

        if ($format === 'excel') {
            return Excel::download(
                new TeacherComplianceExport($rows),
                "rekap-kepatuhan-guru-{$startDate->format('Ymd')}-{$endDate->format('Ymd')}.xlsx"
            );
        }

        $setting = SchoolSetting::current();
        $pdfAssets = $setting->pdfAssets();

        $pdf = Pdf::loadView('reports.pdf.teacher-compliance', compact(
            'setting',
            'activeYear',
            'startDate',
            'endDate',
            'rows',
            'pdfAssets'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("rekap-kepatuhan-guru-{$startDate->format('Ymd')}.pdf")
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function studentAttendance(Request $request): Response|BinaryFileResponse
    {
        if (! in_array($request->user()->role, [UserRole::Admin, UserRole::Kepsek], true)) {
            abort(403);
        }

        $activeYear = AcademicYear::active() ?? AcademicYear::query()->latest()->firstOrFail();
        $startDate = Carbon::parse((string) $request->query('date_from', now()->startOfMonth()->toDateString()));
        $endDate = Carbon::parse((string) $request->query('date_to', now()->toDateString()));
        $classroomId = $request->integer('classroom_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;
        $format = (string) $request->query('format', 'pdf');

        $rows = $this->complianceService->studentAbsenceRecap($activeYear, $startDate, $endDate, $classroomId, $subjectId);

        if ($format === 'excel') {
            return Excel::download(
                new StudentAttendanceExport($rows),
                "rekap-ketidakhadiran-siswa-{$startDate->format('Ymd')}-{$endDate->format('Ymd')}.xlsx"
            );
        }

        $setting = SchoolSetting::current();
        $pdfAssets = $setting->pdfAssets();

        $pdf = Pdf::loadView('reports.pdf.student-attendance', compact(
            'setting',
            'activeYear',
            'startDate',
            'endDate',
            'rows',
            'pdfAssets'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("rekap-ketidakhadiran-siswa-{$startDate->format('Ymd')}.pdf")
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function frequentTruants(Request $request): Response|BinaryFileResponse
    {
        $user = $request->user();
        if ($user->isPembina()) {
            abort(403, 'Pembina Ekskul hanya dapat mengakses laporan ekstrakurikuler.');
        }
        $activeYear = AcademicYear::active() ?? AcademicYear::query()->latest()->firstOrFail();
        $startDate = Carbon::parse((string) $request->query('date_from', now()->startOfMonth()->toDateString()));
        $endDate = Carbon::parse((string) $request->query('date_to', now()->toDateString()));
        $classroomId = $request->integer('classroom_id') ?: null;
        $minAlpa = max(1, $request->integer('min_alpa', 1));
        $periodFrom = $request->integer('period_from') ?: null;
        $periodTo = $request->integer('period_to') ?: null;
        $format = (string) $request->query('format', 'pdf');

        $allowedClassroomIds = $this->resolveAllowedClassroomIds($user, $activeYear);

        $rows = $this->complianceService->frequentTruants(
            academicYear: $activeYear,
            startDate: $startDate,
            endDate: $endDate,
            classroomId: $classroomId,
            minAlpa: $minAlpa,
            allowedClassroomIds: $allowedClassroomIds,
            periodFrom: $periodFrom,
            periodTo: $periodTo,
        );

        if ($format === 'excel') {
            return Excel::download(
                new FrequentTruantsExport($rows),
                "laporan-siswa-sering-bolos-{$startDate->format('Ymd')}-{$endDate->format('Ymd')}.xlsx"
            );
        }

        $setting = SchoolSetting::current();
        $pdfAssets = $setting->pdfAssets();
        $selectedClassroom = $classroomId ? Classroom::query()->find($classroomId) : null;

        $pdf = Pdf::loadView('reports.pdf.frequent-truants', compact(
            'setting',
            'activeYear',
            'startDate',
            'endDate',
            'minAlpa',
            'periodFrom',
            'periodTo',
            'selectedClassroom',
            'rows',
            'pdfAssets'
        ))->setPaper('a4', 'landscape');

        return $pdf->stream("laporan-siswa-sering-bolos-{$startDate->format('Ymd')}.pdf")
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function extracurricularReport(Request $request): Response|BinaryFileResponse
    {
        $user = $request->user();
        $extracurricular = Extracurricular::query()
            ->with(['coach', 'academicYear'])
            ->findOrFail($request->integer('extracurricular_id'));

        if (($user->isGuru() || $user->isPembina()) && ! $extracurricular->isCoachedBy($user)) {
            abort(403, 'Anda hanya dapat mencetak laporan ekstrakurikuler yang Anda bina.');
        }

        $startDate = Carbon::parse((string) $request->query('date_from', now()->startOfMonth()->toDateString()));
        $endDate = Carbon::parse((string) $request->query('date_to', now()->toDateString()));
        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $reportType = (string) $request->query('type', 'journal');
        $format = (string) $request->query('format', 'pdf');
        $setting = SchoolSetting::current();
        $activeYear = $extracurricular->academicYear ?? AcademicYear::active();
        $pdfAssets = $setting->pdfAssets();
        $slug = str($extracurricular->name)->slug();

        if ($reportType === 'attendance' || $format === 'excel') {
            $recap = $this->extracurricularReportService->memberAttendanceRecap($extracurricular, $startDate, $endDate);

            if ($format === 'excel') {
                return Excel::download(
                    new ExtracurricularAttendanceExport($recap['rows'], 'Rekap '.$extracurricular->code),
                    "rekap-ekskul-{$slug}-{$startDate->format('Ymd')}-{$endDate->format('Ymd')}.xlsx"
                );
            }

            $pdf = Pdf::loadView('reports.pdf.extracurricular-attendance', [
                'setting' => $setting,
                'activeYear' => $activeYear,
                'extracurricular' => $extracurricular,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'totalSessions' => $recap['total_sessions'],
                'rows' => $recap['rows'],
                'pdfAssets' => $pdfAssets,
            ])->setPaper('a4', 'landscape');

            return $pdf->stream("rekap-kehadiran-ekskul-{$slug}.pdf")
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $journals = ExtracurricularJournal::query()
            ->with(['coach', 'verifier', 'attendances.student'])
            ->where('extracurricular_id', $extracurricular->id)
            ->whereDate('date', '>=', $startDate->toDateString())
            ->whereDate('date', '<=', $endDate->toDateString())
            ->orderBy('date')
            ->orderBy('meeting_number')
            ->get();

        $pdf = Pdf::loadView('reports.pdf.extracurricular-journals', [
            'setting' => $setting,
            'activeYear' => $activeYear,
            'extracurricular' => $extracurricular,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'journals' => $journals,
            'pdfAssets' => $pdfAssets,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("jurnal-ekskul-{$slug}-{$startDate->format('Ymd')}.pdf")
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function verifyDocument(string $token): View
    {
        $result = $this->signatureService->verifyToken($token);

        return view('reports.verify', $result);
    }

    /**
     * Restrict teacher access to classrooms they teach or supervise as homeroom teacher;
     * Admin and Principal receive null (unrestricted).
     *
     * @return list<int>|null
     */
    protected function resolveAllowedClassroomIds(User $user, ?AcademicYear $activeYear): ?array
    {
        if ($user->isPembina()) {
            return [];
        }

        if (! $user->isGuru()) {
            return null;
        }

        if (! $activeYear) {
            return [];
        }

        $homeroomIds = Classroom::query()
            ->where('academic_year_id', $activeYear->id)
            ->where('homeroom_teacher_id', $user->id)
            ->pluck('id')
            ->all();

        $scheduledIds = TeachingSchedule::query()
            ->where('academic_year_id', $activeYear->id)
            ->where('teacher_id', $user->id)
            ->pluck('classroom_id')
            ->all();

        $journalIds = TeachingJournal::query()
            ->where('academic_year_id', $activeYear->id)
            ->where('teacher_id', $user->id)
            ->pluck('classroom_id')
            ->all();

        return array_values(array_unique(array_map('intval', [...$homeroomIds, ...$scheduledIds, ...$journalIds])));
    }

    /**
     * Build quick period presets (Hari Ini, 7 Hari, 30 Hari, Bulan Ini, Bulan Lalu, Semester Aktif, Tahun Ini).
     *
     * @return array<string, array{label: string, from: string, to: string}>
     */
    protected function buildDatePresets(?AcademicYear $activeYear): array
    {
        $today = now();
        $lastMonth = $today->copy()->subMonthNoOverflow();
        [$semFrom, $semTo] = $this->resolveSemesterDateRange($activeYear);

        return [
            'today' => [
                'label' => 'Hari Ini',
                'from' => $today->toDateString(),
                'to' => $today->toDateString(),
            ],
            '7_days' => [
                'label' => '7 Hari Terakhir',
                'from' => $today->copy()->subDays(6)->toDateString(),
                'to' => $today->toDateString(),
            ],
            '30_days' => [
                'label' => '30 Hari Terakhir',
                'from' => $today->copy()->subDays(29)->toDateString(),
                'to' => $today->toDateString(),
            ],
            'this_month' => [
                'label' => 'Bulan Ini',
                'from' => $today->copy()->startOfMonth()->toDateString(),
                'to' => $today->toDateString(),
            ],
            'last_month' => [
                'label' => 'Bulan Lalu',
                'from' => $lastMonth->copy()->startOfMonth()->toDateString(),
                'to' => $lastMonth->copy()->endOfMonth()->toDateString(),
            ],
            'semester' => [
                'label' => 'Semester Aktif',
                'from' => $semFrom,
                'to' => $semTo,
            ],
            'this_year' => [
                'label' => 'Tahun Ini',
                'from' => $today->copy()->startOfYear()->toDateString(),
                'to' => $today->toDateString(),
            ],
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function resolveSemesterDateRange(?AcademicYear $activeYear): array
    {
        $today = now();

        if ($activeYear && preg_match('/(\d{4})\D+(\d{4})/', (string) $activeYear->name, $m) === 1) {
            $firstYear = (int) $m[1];
            $secondYear = (int) $m[2];

            if ($activeYear->semester === Semester::Genap) {
                return ["{$secondYear}-01-01", "{$secondYear}-06-30"];
            }

            return ["{$firstYear}-07-01", "{$firstYear}-12-31"];
        }

        if ($today->month >= 7) {
            return ["{$today->year}-07-01", "{$today->year}-12-31"];
        }

        return ["{$today->year}-01-01", "{$today->year}-06-30"];
    }
}
