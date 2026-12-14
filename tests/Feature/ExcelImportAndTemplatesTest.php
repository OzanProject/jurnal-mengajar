<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Imports\SchedulesImport;
use App\Imports\StudentsImport;
use App\Imports\SubjectsImport;
use App\Imports\TeachersImport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ExcelImportAndTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_all_excel_templates(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.subjects.template'))->assertOk();
        $this->actingAs($admin)->get(route('admin.teachers.template'))->assertOk();
        $this->actingAs($admin)->get(route('admin.students.template'))->assertOk();
        $this->actingAs($admin)->get(route('admin.schedules.template'))->assertOk();
    }

    public function test_teachers_students_and_schedules_imports_process_rows_and_normalize_phones(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => 'X-RPL-1']);
        Subject::factory()->create(['code' => 'MTK', 'name' => 'Matematika']);

        $teachersImport = new TeachersImport;
        $teachersImport->collection(new Collection([
            ['nama' => 'Guru Import Satu', 'nip' => '19901111', 'email' => 'importguru@sekolah.sch.id', 'no_wa' => '081299998888', 'role' => 'guru', 'password' => 'rahasia123'],
            ['nama' => '', 'email' => ''],
        ]));

        $this->assertSame(1, $teachersImport->importedCount);
        $this->assertSame(1, $teachersImport->skippedCount);
        $importedTeacher = User::query()->where('email', 'importguru@sekolah.sch.id')->firstOrFail();
        $this->assertSame('6281299998888', $importedTeacher->phone);
        $this->assertSame(UserRole::Guru, $importedTeacher->role);

        $studentsImport = new StudentsImport;
        $studentsImport->collection(new Collection([
            ['nisn' => '0099112233', 'nama' => 'Siswa Import', 'jk' => 'P', 'kelas' => 'X-RPL-1', 'no_wa_ortu' => '+62 813-7777-6666'],
        ]));

        $this->assertSame(1, $studentsImport->importedCount);
        $student = Student::query()->where('nisn', '0099112233')->firstOrFail();
        $this->assertSame($classroom->id, $student->classroom_id);
        $this->assertSame('6281377776666', $student->parent_phone);

        $schedulesImport = new SchedulesImport($year->id);
        $schedulesImport->collection(new Collection([
            ['email_guru' => 'importguru@sekolah.sch.id', 'kode_mapel' => 'MTK', 'kelas' => 'X-RPL-1', 'hari' => 'Senin', 'jam_mulai' => 1, 'jam_selesai' => 2],
        ]));

        $this->assertSame(1, $schedulesImport->importedCount);
        $this->assertSame(1, TeachingSchedule::query()->where('teacher_id', $importedTeacher->id)->count());
    }

    public function test_students_import_automatically_creates_missing_classrooms_and_avoids_duplicates(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $existingClassroom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'name' => 'X-RPL-1',
            'grade_level' => 'X',
        ]);

        $import = new StudentsImport(academicYearId: $year->id);
        $import->collection(new Collection([
            ['nisn' => '0011001', 'nama' => 'Siswa Kelas Lama', 'jk' => 'L', 'kelas' => 'x-rpl-1'],
            ['nisn' => '0011002', 'nama' => 'Siswa TKJ 1', 'jk' => 'P', 'kelas' => 'X-TKJ-2'],
            ['nisn' => '0011003', 'nama' => 'Siswa TKJ 2', 'jk' => 'L', 'kelas' => 'X-TKJ-2'],
            ['nisn' => '0011004', 'nama' => 'Siswa IPA', 'jk' => 'P', 'kelas' => 'XII-IPA-1'],
            ['nisn' => '0011005', 'nama' => 'Siswa SMP', 'jk' => 'L', 'kelas' => '7B'],
            ['nisn' => '0011006', 'nama' => 'Siswa Tingkat Eksplisit', 'jk' => 'P', 'kelas' => 'Tahfidz-A', 'tingkat' => 'XI'],
        ]));

        $this->assertSame(6, $import->importedCount);
        $this->assertSame(0, $import->skippedCount);
        $this->assertSame(4, $import->createdClassroomsCount);
        $this->assertSame(5, Classroom::query()->where('academic_year_id', $year->id)->count());

        // Case-insensitive match reuses existing X-RPL-1
        $this->assertSame($existingClassroom->id, Student::query()->where('nisn', '0011001')->value('classroom_id'));

        // New classrooms created with accurately inferred or explicit grade levels
        $tkj = Classroom::query()->where('academic_year_id', $year->id)->where('name', 'X-TKJ-2')->firstOrFail();
        $this->assertSame('X', $tkj->grade_level);
        $this->assertSame(2, $tkj->students()->count());

        $ipa = Classroom::query()->where('academic_year_id', $year->id)->where('name', 'XII-IPA-1')->firstOrFail();
        $this->assertSame('XII', $ipa->grade_level);

        $smp = Classroom::query()->where('academic_year_id', $year->id)->where('name', '7B')->firstOrFail();
        $this->assertSame('7', $smp->grade_level);

        $tahfidz = Classroom::query()->where('academic_year_id', $year->id)->where('name', 'Tahfidz-A')->firstOrFail();
        $this->assertSame('XI', $tahfidz->grade_level);
    }

    public function test_subjects_import_creates_updates_and_skips_invalid_rows(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = Subject::factory()->create(['code' => 'MTK', 'name' => 'Matematika Lama']);

        $import = new SubjectsImport;
        $import->collection(new Collection([
            ['kode' => 'mtk', 'nama' => 'Matematika Wajib'],
            ['kode_mapel' => 'BIND', 'nama_mapel' => 'Bahasa Indonesia'],
            ['kd' => 'inf', 'mata_pelajaran' => 'Informatika'],
            ['kode' => '', 'nama' => 'Tanpa Kode'],
            ['kode' => 'KOSONG', 'nama' => ''],
        ]));

        $this->assertSame(3, $import->importedCount);
        $this->assertSame(2, $import->createdCount);
        $this->assertSame(1, $import->updatedCount);
        $this->assertSame(2, $import->skippedCount);

        $this->assertSame('Matematika Wajib', $existing->fresh()->name);
        $this->assertDatabaseHas('subjects', ['code' => 'BIND', 'name' => 'Bahasa Indonesia']);
        $this->assertDatabaseHas('subjects', ['code' => 'INF', 'name' => 'Informatika']);
        $this->assertSame(3, Subject::query()->count());

        $csv = UploadedFile::fake()->createWithContent(
            'mapel.csv',
            "kode,nama\nPJOK,Pendidikan Jasmani\nSBK,Seni Budaya\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.subjects.import'), ['file' => $csv])
            ->assertRedirect(route('admin.subjects.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('subjects', ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani']);
        $this->assertDatabaseHas('subjects', ['code' => 'SBK', 'name' => 'Seni Budaya']);
        $this->assertSame(5, Subject::query()->count());
    }
}
