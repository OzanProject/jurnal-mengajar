<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\CoachController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DutyScheduleController;
use App\Http\Controllers\Admin\ExtracurricularController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\LessonPeriodController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SchoolSettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WhatsappLogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Principal\ExtracurricularSupervisionController;
use App\Http\Controllers\Principal\MonitoringDashboardController;
use App\Http\Controllers\Principal\SupervisionController;
use App\Http\Controllers\PublicGuideController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Teacher\ExtracurricularJournalController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use App\Http\Controllers\Teacher\TeachingJournalController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('home')
        : redirect()->route('login');
});

Auth::routes(['register' => false]);

Route::get('/verifikasi-dokumen/{token}', [ReportController::class, 'verifyDocument'])->name('documents.verify');
Route::get('/panduan', [PublicGuideController::class, 'index'])->name('guide.public');
Route::get('/panduan/pdf', [PublicGuideController::class, 'downloadPdf'])->name('guide.pdf');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // --- REPORTS (Role checks enforced inside ReportController) ---
    Route::prefix('laporan')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/jurnal-bulanan-pdf', [ReportController::class, 'teacherMonthlyPdf'])->name('teacher-monthly.pdf');
        Route::get('/kepatuhan-guru', [ReportController::class, 'teacherCompliance'])->name('teacher-compliance');
        Route::get('/ketidakhadiran-siswa', [ReportController::class, 'studentAttendance'])->name('student-attendance');
        Route::get('/siswa-sering-bolos', [ReportController::class, 'frequentTruants'])->name('frequent-truants');
        Route::get('/ekstrakurikuler', [ReportController::class, 'extracurricularReport'])->name('extracurricular');
    });

    // --- ADMIN / KURIKULUM ---
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('school-settings', [SchoolSettingController::class, 'edit'])->name('school-settings.edit');
        Route::put('school-settings', [SchoolSettingController::class, 'update'])->name('school-settings.update');
        Route::post('school-settings/test-whatsapp', [SchoolSettingController::class, 'testWhatsapp'])->name('school-settings.test-wa');

        Route::resource('academic-years', AcademicYearController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');

        Route::post('lesson-periods/generate', [LessonPeriodController::class, 'generate'])->name('lesson-periods.generate');
        Route::post('lesson-periods/bulk-action', [LessonPeriodController::class, 'bulkAction'])->name('lesson-periods.bulk-action');
        Route::resource('lesson-periods', LessonPeriodController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('holidays/bulk-action', [HolidayController::class, 'bulkAction'])->name('holidays.bulk-action');
        Route::resource('holidays', HolidayController::class)->only(['index', 'store', 'destroy']);
        Route::post('duty-schedules/bulk-action', [DutyScheduleController::class, 'bulkAction'])->name('duty-schedules.bulk-action');
        Route::resource('duty-schedules', DutyScheduleController::class)->only(['index', 'store', 'destroy']);

        Route::get('subjects/template', [SubjectController::class, 'template'])->name('subjects.template');
        Route::post('subjects/import', [SubjectController::class, 'import'])->name('subjects.import');
        Route::post('subjects/bulk-action', [SubjectController::class, 'bulkAction'])->name('subjects.bulk-action');
        Route::resource('subjects', SubjectController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::post('classrooms/bulk-action', [ClassroomController::class, 'bulkAction'])->name('classrooms.bulk-action');
        Route::resource('classrooms', ClassroomController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('teachers/template', [TeacherController::class, 'template'])->name('teachers.template');
        Route::post('teachers/import', [TeacherController::class, 'import'])->name('teachers.import');
        Route::post('teachers/bulk-action', [TeacherController::class, 'bulkAction'])->name('teachers.bulk-action');
        Route::resource('teachers', TeacherController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::post('users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk-action');
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('students/template', [StudentController::class, 'template'])->name('students.template');
        Route::post('students/import', [StudentController::class, 'import'])->name('students.import');
        Route::post('students/bulk-action', [StudentController::class, 'bulkAction'])->name('students.bulk-action');
        Route::resource('students', StudentController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('schedules/matrix-pdf', [ScheduleController::class, 'matrixPdf'])->name('schedules.matrix-pdf');
        Route::get('schedules/template', [ScheduleController::class, 'template'])->name('schedules.template');
        Route::post('schedules/import', [ScheduleController::class, 'import'])->name('schedules.import');
        Route::post('schedules/bulk-action', [ScheduleController::class, 'bulkAction'])->name('schedules.bulk-action');
        Route::resource('schedules', ScheduleController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::post('extracurriculars/bulk-action', [ExtracurricularController::class, 'bulkAction'])->name('extracurriculars.bulk-action');
        Route::get('extracurriculars/members-template', [ExtracurricularController::class, 'allMembersTemplate'])->name('extracurriculars.members-all.template');
        Route::post('extracurriculars/members-import', [ExtracurricularController::class, 'importAllMembers'])->name('extracurriculars.members-all.import');
        Route::get('extracurriculars/{extracurricular}/members', [ExtracurricularController::class, 'members'])->name('extracurriculars.members');
        Route::get('extracurriculars/{extracurricular}/members/template', [ExtracurricularController::class, 'membersTemplate'])->name('extracurriculars.members.template');
        Route::post('extracurriculars/{extracurricular}/members/import', [ExtracurricularController::class, 'importMembers'])->name('extracurriculars.members.import');
        Route::post('extracurriculars/{extracurricular}/members', [ExtracurricularController::class, 'storeMembers'])->name('extracurriculars.members.store');
        Route::put('extracurriculars/{extracurricular}/members/{member}', [ExtracurricularController::class, 'updateMember'])->name('extracurriculars.members.update');
        Route::delete('extracurriculars/{extracurricular}/members/{member}', [ExtracurricularController::class, 'destroyMember'])->name('extracurriculars.members.destroy');
        Route::post('extracurriculars/{extracurricular}/members/bulk-action', [ExtracurricularController::class, 'bulkMembers'])->name('extracurriculars.members.bulk-action');
        Route::resource('extracurriculars', ExtracurricularController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('coaches/template', [CoachController::class, 'template'])->name('coaches.template');
        Route::post('coaches/import', [CoachController::class, 'import'])->name('coaches.import');
        Route::post('coaches/bulk-action', [CoachController::class, 'bulkAction'])->name('coaches.bulk-action');
        Route::resource('coaches', CoachController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('whatsapp-logs', [WhatsappLogController::class, 'index'])->name('whatsapp-logs.index');
        Route::post('whatsapp-logs/bulk-action', [WhatsappLogController::class, 'bulkAction'])->name('whatsapp-logs.bulk-action');
        Route::post('whatsapp-logs/{whatsappLog}/retry', [WhatsappLogController::class, 'retry'])->name('whatsapp-logs.retry');
    });

    // --- KEPALA SEKOLAH ---
    Route::prefix('kepsek')->name('kepsek.')->middleware('role:kepsek')->group(function (): void {
        Route::get('/', [MonitoringDashboardController::class, 'index'])->name('dashboard');
        Route::get('supervision', [SupervisionController::class, 'index'])->name('supervision.index');
        Route::post('supervision/bulk-verify', [SupervisionController::class, 'bulkVerify'])->name('supervision.bulk-verify');
        Route::post('supervision/bulk-revision', [SupervisionController::class, 'bulkRevision'])->name('supervision.bulk-revision');
        Route::get('supervision/{journal}', [SupervisionController::class, 'show'])->name('supervision.show');
        Route::post('supervision/{journal}/verify', [SupervisionController::class, 'verify'])->name('supervision.verify');

        Route::get('extracurricular-supervision', [ExtracurricularSupervisionController::class, 'index'])->name('extracurricular-supervision.index');
        Route::post('extracurricular-supervision/bulk-verify', [ExtracurricularSupervisionController::class, 'bulkVerify'])->name('extracurricular-supervision.bulk-verify');
        Route::post('extracurricular-supervision/bulk-revision', [ExtracurricularSupervisionController::class, 'bulkRevision'])->name('extracurricular-supervision.bulk-revision');
        Route::get('extracurricular-supervision/{extracurricularJournal}', [ExtracurricularSupervisionController::class, 'show'])->name('extracurricular-supervision.show');
        Route::post('extracurricular-supervision/{extracurricularJournal}/verify', [ExtracurricularSupervisionController::class, 'verify'])->name('extracurricular-supervision.verify');
    });

    // --- GURU (KBM) ---
    Route::prefix('guru')->name('guru.')->middleware('role:guru')->group(function (): void {
        Route::get('/', [TeacherDashboardController::class, 'index'])->name('dashboard');
        Route::get('classrooms/{classroom}/students', [TeachingJournalController::class, 'classroomStudents'])->name('classrooms.students');
        Route::get('next-meeting', [TeachingJournalController::class, 'nextMeeting'])->name('journals.next-meeting');
        Route::post('journals/bulk-action', [TeachingJournalController::class, 'bulkAction'])->name('journals.bulk-action');
        Route::resource('journals', TeachingJournalController::class);
    });

    // --- GURU & PEMBINA EKSKUL (EKSTRAKURIKULER) ---
    Route::prefix('guru')->name('guru.')->middleware('role:guru,pembina')->group(function (): void {
        Route::get('extracurriculars/{extracurricular}/roster', [ExtracurricularJournalController::class, 'roster'])->name('extracurriculars.roster');
        Route::post('extracurricular-journals/bulk-action', [ExtracurricularJournalController::class, 'bulkAction'])->name('extracurricular-journals.bulk-action');
        Route::resource('extracurricular-journals', ExtracurricularJournalController::class);
    });
});
