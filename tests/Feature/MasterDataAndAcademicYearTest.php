<?php

namespace Tests\Feature;

use App\Enums\SchoolLevel;
use App\Enums\Semester;
use App\Enums\WhatsappProvider;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterDataAndAcademicYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_activating_one_academic_year_deactivates_all_others(): void
    {
        $admin = User::factory()->admin()->create();
        $yearA = AcademicYear::factory()->active()->create(['name' => '2025/2026', 'semester' => Semester::Ganjil]);
        $yearB = AcademicYear::factory()->create(['name' => '2026/2027', 'semester' => Semester::Ganjil, 'is_active' => false]);

        $this->actingAs($admin)
            ->post(route('admin.academic-years.activate', $yearB))
            ->assertRedirect(route('admin.academic-years.index'));

        $this->assertFalse($yearA->fresh()->is_active);
        $this->assertTrue($yearB->fresh()->is_active);
        $this->assertSame(1, AcademicYear::query()->where('is_active', true)->count());
    }

    public function test_school_setting_encrypts_wa_api_token_in_database(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMA Negeri 1 Uji Coba',
                'npsn' => '20201234',
                'level' => SchoolLevel::Sma->value,
                'principal_name' => 'Dr. Kepala Sekolah',
                'principal_phone' => '081234567899',
                'wa_enabled' => '1',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_gateway_url' => 'https://api.fonnte.com/send',
                'wa_api_token' => 'SUPER-SECRET-TOKEN-999',
                'wa_reminder_time' => '15:15',
                'wa_digest_time' => '14:45',
                'wa_alpa_alert_enabled' => '1',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = SchoolSetting::current()->fresh();
        $rawTokenInDb = DB::table('school_settings')->where('id', $setting->id)->value('wa_api_token');

        $this->assertSame('6281234567899', $setting->principal_phone);
        $this->assertSame('SUPER-SECRET-TOKEN-999', $setting->wa_api_token);
        $this->assertNotSame('SUPER-SECRET-TOKEN-999', $rawTokenInDb);
    }

    public function test_school_setting_supports_kemenag_levels_and_custom_lainnya_level(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Standard Kemenag level (MTs)
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'MTs Negeri 1 Bandung',
                'npsn' => '20210001',
                'level' => SchoolLevel::Mts->value,
                'principal_name' => 'H. Abdullah, M.Ag.',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = SchoolSetting::current()->fresh();
        $this->assertSame(SchoolLevel::Mts, $setting->level);
        $this->assertSame('MTs', $setting->display_level);
        $this->assertSame('Kemenag', $setting->ministry_label);
        $this->assertNull($setting->custom_level);

        // 2. Selecting LAINNYA without custom_level must fail validation
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SDIT Al-Falah',
                'level' => SchoolLevel::Lainnya->value,
                'custom_level' => '',
                'principal_name' => 'Ust. Ahmad',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertSessionHasErrors('custom_level');

        // 3. Selecting LAINNYA with custom_level saves and displays custom value
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SDIT Al-Falah',
                'level' => SchoolLevel::Lainnya->value,
                'custom_level' => 'SDIT (Sekolah Dasar Islam Terpadu)',
                'principal_name' => 'Ust. Ahmad',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting->refresh();
        $this->assertSame(SchoolLevel::Lainnya, $setting->level);
        $this->assertSame('SDIT (Sekolah Dasar Islam Terpadu)', $setting->custom_level);
        $this->assertSame('SDIT (Sekolah Dasar Islam Terpadu)', $setting->display_level);

        // 4. Switching back to standard Kemendikdasmen level clears custom_level cleanly
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'PAUD Tunas Bangsa',
                'level' => SchoolLevel::Paud->value,
                'custom_level' => 'Should be cleared',
                'principal_name' => 'Ibu Kartini, S.Pd.',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting->refresh();
        $this->assertSame(SchoolLevel::Paud, $setting->level);
        $this->assertNull($setting->custom_level);
        $this->assertSame('PAUD / KB / TPA', $setting->display_level);
        $this->assertSame('Kemendikdasmen', $setting->ministry_label);
    }

    public function test_schedule_creation_rejects_overlapping_teacher_or_classroom(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create();
        $classroomA = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $classroomB = Classroom::factory()->create(['academic_year_id' => $year->id]);
        $subject = Subject::factory()->create();

        TeachingSchedule::factory()->create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroomA->id,
            'subject_id' => $subject->id,
            'day_of_week' => 1,
            'start_period' => 1,
            'end_period' => 3,
        ]);

        // Same teacher overlapping on period 2-4 in another class must fail.
        $this->actingAs($admin)
            ->post(route('admin.schedules.store'), [
                'teacher_id' => $teacher->id,
                'subject_id' => $subject->id,
                'classroom_id' => $classroomB->id,
                'day_of_week' => 1,
                'start_period' => 2,
                'end_period' => 4,
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, TeachingSchedule::query()->count());
    }

    public function test_classrooms_index_displays_male_female_per_class_and_grand_totals(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $classA = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'Kelas A', 'grade_level' => 'X']);
        $classB = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'Kelas B', 'grade_level' => 'X']);

        Student::factory()->count(3)->create(['classroom_id' => $classA->id, 'gender' => 'L', 'is_active' => true]);
        Student::factory()->count(2)->create(['classroom_id' => $classA->id, 'gender' => 'P', 'is_active' => true]);
        Student::factory()->create(['classroom_id' => $classA->id, 'gender' => 'L', 'is_active' => false]);

        Student::factory()->count(4)->create(['classroom_id' => $classB->id, 'gender' => 'L', 'is_active' => true]);
        Student::factory()->count(5)->create(['classroom_id' => $classB->id, 'gender' => 'P', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('admin.classrooms.index'));
        $response->assertOk();

        $totals = $response->viewData('totals');
        $this->assertSame(2, $totals['classrooms']);
        $this->assertSame(7, $totals['male']);
        $this->assertSame(7, $totals['female']);
        $this->assertSame(14, $totals['total']);

        $classrooms = $response->viewData('classrooms')->keyBy('name');
        $this->assertSame(3, (int) $classrooms->get('Kelas A')->male_students_count);
        $this->assertSame(2, (int) $classrooms->get('Kelas A')->female_students_count);
        $this->assertSame(5, (int) $classrooms->get('Kelas A')->active_students_count);
        $this->assertSame(4, (int) $classrooms->get('Kelas B')->male_students_count);
        $this->assertSame(5, (int) $classrooms->get('Kelas B')->female_students_count);
        $this->assertSame(9, (int) $classrooms->get('Kelas B')->active_students_count);

        $response->assertSee('Total Keseluruhan (2 Kelas)');
    }

    public function test_students_index_supports_per_page_whitelist_and_gender_status_filters(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);

        Student::factory()->count(15)->create(['classroom_id' => $classroom->id, 'gender' => 'L', 'is_active' => true]);
        Student::factory()->count(12)->create(['classroom_id' => $classroom->id, 'gender' => 'P', 'is_active' => true]);
        Student::factory()->count(3)->create(['classroom_id' => $classroom->id, 'gender' => 'L', 'is_active' => false]);

        // 1. per_page=10 returns exactly 10 items out of 30
        $resp10 = $this->actingAs($admin)->get(route('admin.students.index', ['per_page' => 10]));
        $resp10->assertOk();
        $this->assertCount(10, $resp10->viewData('students')->items());
        $this->assertSame(30, $resp10->viewData('students')->total());

        // 2. per_page=all returns all 30 items on one page
        $respAll = $this->actingAs($admin)->get(route('admin.students.index', ['per_page' => 'all']));
        $respAll->assertOk();
        $this->assertCount(30, $respAll->viewData('students')->items());

        // 3. Invalid per_page safely falls back to 25
        $respInvalid = $this->actingAs($admin)->get(route('admin.students.index', ['per_page' => 99999]));
        $respInvalid->assertOk();
        $this->assertCount(25, $respInvalid->viewData('students')->items());
        $this->assertSame('25', $respInvalid->viewData('perPageOption'));

        // 4. Combined filter: gender=L & status=active -> 15 students
        $respFiltered = $this->actingAs($admin)->get(route('admin.students.index', [
            'gender' => 'L',
            'status' => 'active',
            'per_page' => 20,
        ]));
        $respFiltered->assertOk();
        $this->assertSame(15, $respFiltered->viewData('students')->total());
    }

    public function test_teachers_and_users_modules_are_strictly_separated_by_role(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $kepsek = User::factory()->kepsek()->create(['name' => 'Kepsek Utama']);
        $guru = User::factory()->guru()->create(['name' => 'Guru Matematika']);

        // 1. /admin/teachers only lists Guru (never Admin or Kepsek)
        $teachersResp = $this->actingAs($admin)->get(route('admin.teachers.index'));
        $teachersResp->assertOk()->assertSee('Guru Matematika');
        $teacherIds = $teachersResp->viewData('teachers')->pluck('id')->all();
        $this->assertSame([$guru->id], $teacherIds);

        // Creating via /admin/teachers automatically assigns role = guru
        $this->actingAs($admin)->post(route('admin.teachers.store'), [
            'name' => 'Guru Fisika Baru',
            'email' => 'fisika@sekolah.sch.id',
            'phone' => '081234560000',
            'password' => 'password123',
            'is_active' => '1',
        ])->assertRedirect(route('admin.teachers.index'));

        $this->assertSame('guru', User::query()->where('email', 'fisika@sekolah.sch.id')->firstOrFail()->role->value);

        // Cannot modify or delete Admin/Kepsek via /admin/teachers
        $this->actingAs($admin)->delete(route('admin.teachers.destroy', $kepsek))->assertNotFound();

        // 2. /admin/users only lists Admin & Kepsek (never Guru)
        $usersResp = $this->actingAs($admin)->get(route('admin.users.index'));
        $usersResp->assertOk()
            ->assertSee('Admin Utama')
            ->assertSee('Kepsek Utama')
            ->assertDontSee('Guru Matematika');
        $managedIds = $usersResp->viewData('users')->pluck('id')->all();
        $this->assertContains($admin->id, $managedIds);
        $this->assertContains($kepsek->id, $managedIds);
        $this->assertNotContains($guru->id, $managedIds);

        // Creating with role=guru via /admin/users must be rejected
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Salah Masuk',
            'email' => 'salah@sekolah.sch.id',
            'role' => 'guru',
            'password' => 'password123',
        ])->assertSessionHasErrors('role');

        // Creating a new Kepsek via /admin/users succeeds
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Plt. Kepala Sekolah',
            'email' => 'plt.kepsek@sekolah.sch.id',
            'role' => 'kepsek',
            'password' => 'password123',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('kepsek', User::query()->where('email', 'plt.kepsek@sekolah.sch.id')->firstOrFail()->role->value);

        // Cannot delete a Guru via /admin/users
        $this->actingAs($admin)->delete(route('admin.users.destroy', $guru))->assertNotFound();
    }

    public function test_schedules_index_supports_per_page_whitelist_subject_and_search_filters(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $teacher = User::factory()->guru()->create(['name' => 'Pak Joko']);
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'X-RPL-1']);
        $math = Subject::factory()->create(['code' => 'MTK', 'name' => 'Matematika']);
        $bio = Subject::factory()->create(['code' => 'BIO', 'name' => 'Biologi']);

        for ($day = 1; $day <= 6; $day++) {
            TeachingSchedule::factory()->create([
                'academic_year_id' => $year->id,
                'teacher_id' => $teacher->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $math->id,
                'day_of_week' => $day,
                'start_period' => 1,
                'end_period' => 2,
            ]);
            TeachingSchedule::factory()->create([
                'academic_year_id' => $year->id,
                'teacher_id' => $teacher->id,
                'classroom_id' => $classroom->id,
                'subject_id' => $bio->id,
                'day_of_week' => $day,
                'start_period' => 3,
                'end_period' => 4,
            ]);
        }

        // per_page=10 returns 10 of 12 schedules
        $resp10 = $this->actingAs($admin)->get(route('admin.schedules.index', ['per_page' => 10]));
        $resp10->assertOk();
        $this->assertCount(10, $resp10->viewData('schedules')->items());
        $this->assertSame(12, $resp10->viewData('schedules')->total());

        // subject_id filter returns 6 Biologi schedules
        $respBio = $this->actingAs($admin)->get(route('admin.schedules.index', ['subject_id' => $bio->id]));
        $respBio->assertOk();
        $this->assertSame(6, $respBio->viewData('schedules')->total());

        // invalid per_page safely falls back to 25
        $respInvalid = $this->actingAs($admin)->get(route('admin.schedules.index', ['per_page' => 99999]));
        $respInvalid->assertOk();
        $this->assertSame('25', $respInvalid->viewData('perPageOption'));
    }
}
