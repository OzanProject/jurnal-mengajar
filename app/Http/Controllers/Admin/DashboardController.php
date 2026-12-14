<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activeYear = AcademicYear::active();
        $setting = SchoolSetting::current();

        $stats = [
            'teachers' => User::query()->where('role', UserRole::Guru)->where('is_active', true)->count(),
            'students' => Student::query()->where('is_active', true)->count(),
            'classrooms' => Classroom::query()
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->count(),
            'subjects' => Subject::query()->count(),
            'schedules' => TeachingSchedule::query()
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->count(),
        ];

        $recentWaLogs = WhatsappLog::query()->latest()->limit(6)->get();

        return view('admin.dashboard', compact('activeYear', 'setting', 'stats', 'recentWaLogs'));
    }
}
