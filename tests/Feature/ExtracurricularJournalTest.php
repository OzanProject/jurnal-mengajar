<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\ExtracurricularCategory;
use App\Enums\JournalStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Extracurricular;
use App\Models\ExtracurricularJournal;
use App\Models\ExtracurricularMember;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\ExtracurricularSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ExtracurricularJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_extracurriculars_cross_class_members_and_seeder(): void
    {
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->guru()->create(['name' => 'Pembina Paskibra']);
        $year = AcademicYear::factory()->active()->create();
        $class7A = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '7A']);
        $class8B = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '8B']);

        $student1 = Student::factory()->create(['classroom_id' => $class7A->id, 'name' => 'Siswa Tujuh']);
        $student2 = Student::factory()->create(['classroom_id' => $class8B->id, 'name' => 'Siswa Delapan']);

        // Default seeder creates Pramuka, Paskibra, PMR, Futsal idempotently
        $this->seed(ExtracurricularSeeder::class);
        $this->assertSame(4, Extracurricular::query()->count());
        $this->assertDatabaseHas('extracurriculars', ['code' => 'PASKIBRA', 'name' => 'Paskibra']);
        $this->assertDatabaseHas('extracurriculars', ['code' => 'PRAMUKA', 'category' => ExtracurricularCategory::Wajib->value]);
        $this->assertDatabaseHas('extracurriculars', ['code' => 'PMR']);
        $this->assertDatabaseHas('extracurriculars', ['code' => 'FUTSAL']);

        // Admin creates a new extracurricular
        $this->actingAs($admin)
            ->post(route('admin.extracurriculars.store'), [
                'academic_year_id' => $year->id,
                'code' => 'ROHIS',
                'name' => 'Rohani Islam',
                'category' => ExtracurricularCategory::Pilihan->value,
                'coach_id' => $coach->id,
                'schedule_day' => 5,
                'start_time' => '13:30',
                'end_time' => '15:00',
                'location' => 'Masjid Sekolah',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $rohis = Extracurricular::query()->where('code', 'ROHIS')->firstOrFail();

        // Enroll cross-class students (7A + 8B) in bulk
        $this->actingAs($admin)
            ->post(route('admin.extracurriculars.members.store', $rohis), [
                'student_ids' => [$student1->id, $student2->id],
                'role_title' => 'Anggota',
            ])
            ->assertRedirect(route('admin.extracurriculars.members', $rohis));

        $this->assertSame(2, ExtracurricularMember::query()->where('extracurricular_id', $rohis->id)->count());

        // Update member role & bulk remove
        $member1 = ExtracurricularMember::query()->where('student_id', $student1->id)->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.extracurriculars.members.update', [$rohis, $member1]), [
                'role_title' => 'Ketua / Pratama',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.extracurriculars.members', $rohis));

        $this->assertSame('Ketua / Pratama', $member1->fresh()->role_title);

        $this->actingAs($admin)
            ->post(route('admin.extracurriculars.members.bulk-action', $rohis), [
                'action' => 'delete',
                'ids' => [$member1->id],
            ])
            ->assertRedirect(route('admin.extracurriculars.members', $rohis));

        $this->assertSame(1, ExtracurricularMember::query()->where('extracurricular_id', $rohis->id)->count());

        // Bulk deactivate extracurricular
        $this->actingAs($admin)
            ->post(route('admin.extracurriculars.bulk-action'), [
                'action' => 'deactivate',
                'ids' => [$rohis->id],
            ])
            ->assertRedirect();

        $this->assertFalse($rohis->fresh()->is_active);
    }

    public function test_coach_journal_lifecycle_principal_supervision_and_pdf_excel_reports(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $coach = User::factory()->guru()->create(['name' => 'Pembina Futsal']);
        $otherGuru = User::factory()->guru()->create();
        $kepsek = User::factory()->kepsek()->create();
        $classroom = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '9A']);

        $s1 = Student::factory()->create(['classroom_id' => $classroom->id, 'name' => 'Kapten Futsal']);
        $s2 = Student::factory()->create(['classroom_id' => $classroom->id, 'name' => 'Kiper Futsal']);

        $futsal = Extracurricular::query()->create([
            'academic_year_id' => $year->id,
            'code' => 'FUTSAL',
            'name' => 'Futsal',
            'category' => ExtracurricularCategory::Pilihan,
            'coach_id' => $coach->id,
            'schedule_day' => 4,
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
            'location' => 'Lapangan Futsal',
            'is_active' => true,
        ]);

        ExtracurricularMember::query()->create(['extracurricular_id' => $futsal->id, 'student_id' => $s1->id, 'role_title' => 'Kapten Tim']);
        ExtracurricularMember::query()->create(['extracurricular_id' => $futsal->id, 'student_id' => $s2->id, 'role_title' => 'Anggota']);

        // AJAX roster endpoint returns active members & next meeting 1
        $this->actingAs($coach)
            ->getJson(route('guru.extracurriculars.roster', $futsal))
            ->assertOk()
            ->assertJsonPath('next_meeting', 1)
            ->assertJsonCount(2, 'members');

        // Coach saves Draft journal with sparse attendance (s1 Hadir, s2 Alpa)
        $this->actingAs($coach)
            ->post(route('guru.extracurricular-journals.store'), [
                'extracurricular_id' => $futsal->id,
                'date' => now()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'location' => 'Lapangan Futsal',
                'topic' => 'Latihan Passing & Small-Sided Game',
                'learning_objective' => 'Meningkatkan akurasi umpan pendek',
                'activities' => 'Pemanasan 15 menit, drill passing berpasangan, game 5v5, pendinginan.',
                'evaluation' => 'Passing meningkat signifikan.',
                'submit_mode' => 'draft',
                'attendance' => [
                    $s1->id => 'H',
                    $s2->id => 'A',
                ],
            ])
            ->assertRedirect();

        $journal = ExtracurricularJournal::query()->firstOrFail();
        $this->assertSame(JournalStatus::Draft, $journal->status);
        $this->assertSame(1, $journal->meeting_number);
        $this->assertSame(2, $journal->total_members_snapshot);
        $this->assertSame(1, $journal->attendances()->count());
        $this->assertSame(AttendanceStatus::Alpa, $journal->attendances()->first()->status);

        $summary = $journal->attendanceSummary();
        $this->assertSame(1, $summary['hadir']);
        $this->assertSame(1, $summary['alpa']);
        $this->assertSame(50.0, $summary['percentage']);

        // Coach bulk submits draft to Principal
        $this->actingAs($coach)
            ->post(route('guru.extracurricular-journals.bulk-action'), [
                'action' => 'submit',
                'ids' => [$journal->id],
            ])
            ->assertRedirect(route('guru.extracurricular-journals.index'));

        $this->assertSame(JournalStatus::Submitted, $journal->fresh()->status);

        // Principal bulk revision then coach re-submits then Principal bulk ACC
        $this->actingAs($kepsek)
            ->post(route('kepsek.extracurricular-supervision.bulk-revision'), [
                'journal_ids' => [$journal->id],
                'principal_note' => 'Mohon lengkapi catatan tindak lanjut persiapan turnamen.',
            ])
            ->assertRedirect(route('kepsek.extracurricular-supervision.index'));

        $this->assertSame(JournalStatus::Revision, $journal->fresh()->status);

        $this->actingAs($coach)
            ->put(route('guru.extracurricular-journals.update', $journal), [
                'date' => now()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'topic' => 'Latihan Passing & Small-Sided Game',
                'activities' => 'Pemanasan, drill passing, game 5v5, evaluasi.',
                'follow_up' => 'Sparring internal minggu depan.',
                'submit_mode' => 'submit',
                'attendance' => [$s1->id => 'H', $s2->id => 'A'],
            ])
            ->assertRedirect();

        $this->actingAs($kepsek)
            ->post(route('kepsek.extracurricular-supervision.bulk-verify'), [
                'journal_ids' => [$journal->id],
            ])
            ->assertRedirect(route('kepsek.extracurricular-supervision.index'));

        $this->assertSame(JournalStatus::Verified, $journal->fresh()->status);

        // Locked after ACC: coach cannot delete verified journal
        $this->actingAs($coach)
            ->delete(route('guru.extracurricular-journals.destroy', $journal))
            ->assertForbidden();

        // Reports: PDF Journal, PDF Attendance & Predicate, Excel Attendance
        $journalPdf = $this->actingAs($kepsek)->get(route('reports.extracurricular', [
            'extracurricular_id' => $futsal->id,
            'type' => 'journal',
            'format' => 'pdf',
        ]));
        $journalPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $journalPdf->headers->get('content-type'));

        $attPdf = $this->actingAs($coach)->get(route('reports.extracurricular', [
            'extracurricular_id' => $futsal->id,
            'type' => 'attendance',
            'format' => 'pdf',
        ]));
        $attPdf->assertOk();

        $this->actingAs($kepsek)->get(route('reports.extracurricular', [
            'extracurricular_id' => $futsal->id,
            'type' => 'attendance',
            'format' => 'excel',
        ]))->assertOk();

        // Unrelated teacher cannot export another coach's extracurricular report
        $this->actingAs($otherGuru)->get(route('reports.extracurricular', [
            'extracurricular_id' => $futsal->id,
            'type' => 'journal',
            'format' => 'pdf',
        ]))->assertForbidden();
    }

    public function test_admin_can_download_templates_and_import_extracurricular_members_single_and_multi(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->active()->create();
        $class7A = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '7A']);

        $this->seed(ExtracurricularSeeder::class);
        $paskibra = Extracurricular::query()->where('code', 'PASKIBRA')->firstOrFail();
        $pramuka = Extracurricular::query()->where('code', 'PRAMUKA')->firstOrFail();
        $futsal = Extracurricular::query()->where('code', 'FUTSAL')->firstOrFail();

        $s1 = Student::factory()->create(['classroom_id' => $class7A->id, 'nisn' => '0011223344', 'name' => 'Rafi Pratama']);
        $s2 = Student::factory()->create(['classroom_id' => $class7A->id, 'nisn' => '0011223345', 'name' => 'Dewi Lestari']);

        // 1. Download both Excel templates
        $this->actingAs($admin)->get(route('admin.extracurriculars.members-all.template'))->assertOk();
        $this->actingAs($admin)->get(route('admin.extracurriculars.members.template', $paskibra))->assertOk();

        // 2. Import members directly into Paskibra (by NISN + fallback by name + unknown skipped)
        $singleCsv = UploadedFile::fake()->createWithContent(
            'anggota-paskibra.csv',
            "nisn,nama_siswa,jabatan\n0011223344,Rafi Pratama,Ketua / Pratama\n,Dewi Lestari,Sekretaris\n9999999999,Tidak Ada,Anggota\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.extracurriculars.members.import', $paskibra), ['file' => $singleCsv])
            ->assertRedirect(route('admin.extracurriculars.members', $paskibra))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('extracurricular_members', [
            'extracurricular_id' => $paskibra->id,
            'student_id' => $s1->id,
            'role_title' => 'Ketua / Pratama',
        ]);
        $this->assertDatabaseHas('extracurricular_members', [
            'extracurricular_id' => $paskibra->id,
            'student_id' => $s2->id,
            'role_title' => 'Sekretaris',
        ]);

        // 3. Bulk import across multiple extracurriculars (including comma-separated "PRAMUKA, FUTSAL")
        $multiCsv = UploadedFile::fake()->createWithContent(
            'anggota-massal.csv',
            "nisn,nama_siswa,ekskul,jabatan\n0011223344,Rafi Pratama,\"PRAMUKA, FUTSAL\",Kapten Tim\n0011223345,Dewi Lestari,Pramuka,Anggota\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.extracurriculars.members-all.import'), ['file' => $multiCsv])
            ->assertRedirect(route('admin.extracurriculars.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('extracurricular_members', [
            'extracurricular_id' => $pramuka->id,
            'student_id' => $s1->id,
            'role_title' => 'Kapten Tim',
        ]);
        $this->assertDatabaseHas('extracurricular_members', [
            'extracurricular_id' => $futsal->id,
            'student_id' => $s1->id,
            'role_title' => 'Kapten Tim',
        ]);
        $this->assertDatabaseHas('extracurricular_members', [
            'extracurricular_id' => $pramuka->id,
            'student_id' => $s2->id,
            'role_title' => 'Anggota',
        ]);

        // 4. Hierarchy ordering puts Ketua / Pratama -> Wakil Ketua -> Sekretaris -> Bendahara -> Anggota (A-Z)
        $s3 = Student::factory()->create(['classroom_id' => $class7A->id, 'name' => 'Ahmad Anggota']);
        $s4 = Student::factory()->create(['classroom_id' => $class7A->id, 'name' => 'Zara Wakil']);
        $s5 = Student::factory()->create(['classroom_id' => $class7A->id, 'name' => 'Budi Bendahara']);

        ExtracurricularMember::query()->create(['extracurricular_id' => $paskibra->id, 'student_id' => $s3->id, 'role_title' => 'Anggota']);
        ExtracurricularMember::query()->create(['extracurricular_id' => $paskibra->id, 'student_id' => $s4->id, 'role_title' => 'Wakil Ketua']);
        ExtracurricularMember::query()->create(['extracurricular_id' => $paskibra->id, 'student_id' => $s5->id, 'role_title' => 'Bendahara']);

        $orderedRoles = ExtracurricularMember::query()
            ->where('extracurricular_id', $paskibra->id)
            ->orderByHierarchy()
            ->pluck('role_title')
            ->all();

        $this->assertSame([
            'Ketua / Pratama',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara',
            'Anggota',
        ], $orderedRoles);
    }

    public function test_external_pembina_coaches_menu_multi_coach_assignment_and_strict_role_isolation(): void
    {
        $admin = User::factory()->admin()->create();
        $internalGuru = User::factory()->guru()->create(['name' => 'Guru Pembina Internal']);
        $year = AcademicYear::factory()->active()->create();
        $class8A = Classroom::factory()->create(['academic_year_id' => $year->id, 'name' => '8A']);
        $student = Student::factory()->create(['classroom_id' => $class8A->id, 'name' => 'Peserta Paskibra']);

        $this->seed(ExtracurricularSeeder::class);
        $paskibra = Extracurricular::query()->where('code', 'PASKIBRA')->firstOrFail();
        $futsal = Extracurricular::query()->where('code', 'FUTSAL')->firstOrFail();

        // Ensure $internalGuru ONLY coaches Paskibra (not Futsal/PMR/Pramuka)
        Extracurricular::query()->where('id', '!=', $paskibra->id)->update(['coach_id' => null]);
        ExtracurricularMember::query()->create(['extracurricular_id' => $paskibra->id, 'student_id' => $student->id]);

        // 1. Admin creates external coach & assigns Paskibra
        $this->actingAs($admin)
            ->post(route('admin.coaches.store'), [
                'name' => 'Pelatih Eksternal PPI',
                'email' => 'ppi.eksternal@sekolah.sch.id',
                'phone' => '081234500001',
                'coach_institution' => 'Purna Paskibraka Indonesia',
                'password' => 'rahasia123',
                'is_active' => '1',
                'extracurricular_ids' => [$paskibra->id],
            ])
            ->assertRedirect(route('admin.coaches.index'));

        $externalCoach = User::query()->where('email', 'ppi.eksternal@sekolah.sch.id')->firstOrFail();
        $this->assertSame(UserRole::Pembina, $externalCoach->role);
        $this->assertTrue($paskibra->fresh()->isCoachedBy($externalCoach));

        // 2. Multi-coach: assign BOTH internal Guru and external Pembina to Paskibra
        $this->actingAs($admin)
            ->put(route('admin.extracurriculars.update', $paskibra), [
                'academic_year_id' => $year->id,
                'code' => $paskibra->code,
                'name' => $paskibra->name,
                'category' => $paskibra->category->value,
                'coach_ids' => [$internalGuru->id, $externalCoach->id],
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue($paskibra->fresh()->isCoachedBy($internalGuru));
        $this->assertTrue($paskibra->fresh()->isCoachedBy($externalCoach));

        // 3. External Pembina is strictly excluded from Admin Data Guru list
        $teachersResp = $this->actingAs($admin)->get(route('admin.teachers.index'));
        $teachersResp->assertOk();
        $this->assertFalse($teachersResp->viewData('teachers')->pluck('id')->contains($externalCoach->id));

        // 4. External Pembina redirects from /home directly to Extracurricular Journals & cannot access KBM dashboard
        $this->actingAs($externalCoach)
            ->get(route('home'))
            ->assertRedirect(route('guru.extracurricular-journals.index'));

        $this->actingAs($externalCoach)->get(route('guru.dashboard'))->assertForbidden();
        $this->actingAs($externalCoach)->get(route('guru.journals.index'))->assertForbidden();
        $this->actingAs($externalCoach)->get(route('reports.teacher-monthly.pdf'))->assertForbidden();

        // 5. Internal Guru (Pembina Paskibra) ALSO strictly locked to Paskibra (cannot pick or submit Futsal)
        $guruCreateResp = $this->actingAs($internalGuru)->get(route('guru.extracurricular-journals.create'));
        $guruCreateResp->assertOk()
            ->assertSee('Paskibra')
            ->assertSee('Terkunci');
        $this->assertSame([$paskibra->id], $guruCreateResp->viewData('extracurriculars')->pluck('id')->all());

        $this->actingAs($internalGuru)
            ->post(route('guru.extracurricular-journals.store'), [
                'extracurricular_id' => $futsal->id,
                'date' => now()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'topic' => 'Guru Paskibra Coba Isi Futsal',
                'activities' => 'Seharusnya ditolak.',
            ])
            ->assertForbidden();

        $this->actingAs($internalGuru)
            ->getJson(route('guru.extracurriculars.roster', $futsal))
            ->assertForbidden();

        // 6. External Pembina CAN submit journal & print report for Paskibra, but NOT for unassigned Futsal
        $this->actingAs($externalCoach)
            ->post(route('guru.extracurricular-journals.store'), [
                'extracurricular_id' => $paskibra->id,
                'date' => now()->toDateString(),
                'start_time' => '08:00',
                'end_time' => '10:00',
                'topic' => 'Latihan PBB Langkah Tegap',
                'activities' => 'Pemanasan, latihan langkah tegap, formasi pengibaran.',
                'submit_mode' => 'submit',
            ])
            ->assertRedirect();

        $this->actingAs($externalCoach)
            ->post(route('guru.extracurricular-journals.store'), [
                'extracurricular_id' => $futsal->id,
                'date' => now()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'topic' => 'Coba Akses Futsal',
                'activities' => 'Seharusnya ditolak.',
            ])
            ->assertForbidden();

        $this->actingAs($externalCoach)
            ->get(route('reports.extracurricular', ['extracurricular_id' => $paskibra->id, 'type' => 'journal', 'format' => 'pdf']))
            ->assertOk();

        $this->actingAs($externalCoach)
            ->get(route('reports.extracurricular', ['extracurricular_id' => $futsal->id, 'type' => 'journal', 'format' => 'pdf']))
            ->assertForbidden();

        // 6. Template download & Excel import for external coaches
        $this->actingAs($admin)->get(route('admin.coaches.template'))->assertOk();

        $csv = UploadedFile::fake()->createWithContent(
            'pembina.csv',
            "nama,email,no_wa,instansi,ekskul,password\nPelatih Futsal Baru,futsal.coach@sekolah.sch.id,081234500099,Klub Futsal,FUTSAL,pass1234\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.coaches.import'), ['file' => $csv])
            ->assertRedirect(route('admin.coaches.index'))
            ->assertSessionHas('success');

        $importedCoach = User::query()->where('email', 'futsal.coach@sekolah.sch.id')->firstOrFail();
        $this->assertSame(UserRole::Pembina, $importedCoach->role);
        $this->assertTrue($futsal->fresh()->isCoachedBy($importedCoach));

        // 7. Bulk delete on coaches never touches internal Guru accounts
        $this->actingAs($admin)
            ->post(route('admin.coaches.bulk-action'), [
                'action' => 'delete',
                'ids' => [$importedCoach->id, $internalGuru->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $importedCoach->id]);
        $this->assertDatabaseHas('users', ['id' => $internalGuru->id]);
    }
}
