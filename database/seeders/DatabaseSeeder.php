<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\JournalStatus;
use App\Enums\SchoolLevel;
use App\Enums\Semester;
use App\Enums\UserRole;
use App\Enums\WhatsappProvider;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\JournalAttendance;
use App\Models\LessonPeriod;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingJournal;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SchoolSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'SMK Negeri 1 Teknologi Nusantara',
                'npsn' => '20261213',
                'level' => SchoolLevel::Smk,
                'address' => 'Jl. Merdeka Pendidikan No. 45, Kota Bandung, Jawa Barat 40111',
                'principal_name' => 'Dr. H. Hendra Wijaya, M.Pd.',
                'principal_nip' => '197205141998021003',
                'principal_phone' => '6281200000001',
                'wa_enabled' => false,
                'wa_provider' => WhatsappProvider::Fonnte,
                'wa_gateway_url' => config('whatsapp.url', 'https://api.fonnte.com/send'),
                'wa_reminder_time' => '15:00:00',
                'wa_digest_time' => '14:30:00',
                'wa_alpa_alert_enabled' => true,
                'wa_notify_parent' => false,
            ]
        );

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@sekolah.sch.id'],
            [
                'name' => 'Budi Santoso, S.Kom.',
                'nip' => '198501102010011001',
                'phone' => '6281200000000',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
            ]
        );

        $kepsek = User::query()->updateOrCreate(
            ['email' => 'kepsek@sekolah.sch.id'],
            [
                'name' => 'Dr. H. Hendra Wijaya, M.Pd.',
                'nip' => '197205141998021003',
                'phone' => '6281200000001',
                'password' => Hash::make('password'),
                'role' => UserRole::Kepsek,
                'is_active' => true,
            ]
        );

        $teachersData = [
            ['email' => 'guru1@sekolah.sch.id', 'name' => 'Siti Aminah, S.Pd.', 'nip' => '198803122014022001', 'phone' => '6281200000011'],
            ['email' => 'guru2@sekolah.sch.id', 'name' => 'Ahmad Rizky, M.Pd.', 'nip' => '198707212015011002', 'phone' => '6281200000012'],
            ['email' => 'guru3@sekolah.sch.id', 'name' => 'Dewi Lestari, S.Kom.', 'nip' => '199104182019032004', 'phone' => '6281200000013'],
        ];

        $teachers = [];
        foreach ($teachersData as $item) {
            $teachers[] = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'nip' => $item['nip'],
                    'phone' => $item['phone'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Guru,
                    'is_active' => true,
                ]
            );
        }

        $academicYear = AcademicYear::query()->updateOrCreate(
            ['name' => '2026/2027', 'semester' => Semester::Ganjil],
            ['is_active' => true]
        );

        AcademicYear::query()->updateOrCreate(
            ['name' => '2026/2027', 'semester' => Semester::Genap],
            ['is_active' => false]
        );

        $periods = [
            [1, '07:00:00', '07:45:00', 'Jam ke-1'],
            [2, '07:45:00', '08:30:00', 'Jam ke-2'],
            [3, '08:30:00', '09:15:00', 'Jam ke-3'],
            [4, '09:30:00', '10:15:00', 'Jam ke-4'],
            [5, '10:15:00', '11:00:00', 'Jam ke-5'],
            [6, '11:00:00', '11:45:00', 'Jam ke-6'],
            [7, '12:30:00', '13:15:00', 'Jam ke-7'],
            [8, '13:15:00', '14:00:00', 'Jam ke-8'],
            [9, '14:00:00', '14:45:00', 'Jam ke-9'],
            [10, '14:45:00', '15:30:00', 'Jam ke-10'],
        ];

        foreach ($periods as [$number, $start, $end, $label]) {
            LessonPeriod::query()->updateOrCreate(
                ['period_number' => $number],
                ['start_time' => $start, 'end_time' => $end, 'label' => $label]
            );
        }

        $subjectsData = [
            ['code' => 'MTK', 'name' => 'Matematika'],
            ['code' => 'BIN', 'name' => 'Bahasa Indonesia'],
            ['code' => 'PWEB', 'name' => 'Pemrograman Web & Perangkat Bergerak'],
            ['code' => 'BDT', 'name' => 'Basis Data'],
        ];

        $subjects = [];
        foreach ($subjectsData as $sub) {
            $subjects[] = Subject::query()->updateOrCreate(['code' => $sub['code']], ['name' => $sub['name']]);
        }

        $classroomsData = [
            ['name' => 'X-RPL-1', 'grade_level' => 'X', 'homeroom_teacher_id' => $teachers[0]->id],
            ['name' => 'XI-RPL-1', 'grade_level' => 'XI', 'homeroom_teacher_id' => $teachers[1]->id],
            ['name' => 'XII-RPL-1', 'grade_level' => 'XII', 'homeroom_teacher_id' => $teachers[2]->id],
        ];

        $classrooms = [];
        foreach ($classroomsData as $cls) {
            $classrooms[] = Classroom::query()->updateOrCreate(
                ['academic_year_id' => $academicYear->id, 'name' => $cls['name']],
                ['grade_level' => $cls['grade_level'], 'homeroom_teacher_id' => $cls['homeroom_teacher_id']]
            );
        }

        $studentNames = [
            'Aditya Pratama', 'Aisyah Putri Rahma', 'Bagas Saputra', 'Citra Dewi Anggraini',
            'Dimas Kurniawan', 'Eka Wulandari', 'Fajar Nugroho', 'Gita Permatasari',
            'Hafiz Ramadhan', 'Intan Nuraini', 'Joko Susilo', 'Kirana Azzahra',
        ];

        $counter = 1;
        foreach ($classrooms as $classroom) {
            foreach (array_slice($studentNames, 0, 8) as $idx => $sName) {
                Student::query()->updateOrCreate(
                    ['nisn' => sprintf('0092026%03d', $counter)],
                    [
                        'classroom_id' => $classroom->id,
                        'name' => $sName.' ('.$classroom->name.')',
                        'gender' => $idx % 2 === 0 ? 'L' : 'P',
                        'parent_phone' => sprintf('628130000%04d', $counter),
                        'is_active' => true,
                    ]
                );
                $counter++;
            }
        }

        for ($day = 1; $day <= 6; $day++) {
            TeachingSchedule::query()->firstOrCreate([
                'academic_year_id' => $academicYear->id,
                'teacher_id' => $teachers[0]->id,
                'subject_id' => $subjects[0]->id,
                'classroom_id' => $classrooms[0]->id,
                'day_of_week' => $day,
                'start_period' => 1,
                'end_period' => 2,
            ]);

            TeachingSchedule::query()->firstOrCreate([
                'academic_year_id' => $academicYear->id,
                'teacher_id' => $teachers[1]->id,
                'subject_id' => $subjects[1]->id,
                'classroom_id' => $classrooms[1]->id,
                'day_of_week' => $day,
                'start_period' => 3,
                'end_period' => 4,
            ]);

            TeachingSchedule::query()->firstOrCreate([
                'academic_year_id' => $academicYear->id,
                'teacher_id' => $teachers[2]->id,
                'subject_id' => $subjects[2]->id,
                'classroom_id' => $classrooms[2]->id,
                'day_of_week' => $day,
                'start_period' => 5,
                'end_period' => 6,
            ]);
        }

        // Seed 1 sample verified journal for yesterday (if not Sunday) so dashboard/reports immediately show live data.
        $sampleDate = now()->subDay();
        if ($sampleDate->dayOfWeekIso <= 6) {
            $sampleSchedule = TeachingSchedule::query()
                ->where('academic_year_id', $academicYear->id)
                ->where('teacher_id', $teachers[0]->id)
                ->where('day_of_week', $sampleDate->dayOfWeekIso)
                ->first();

            if ($sampleSchedule) {
                $journal = TeachingJournal::query()->firstOrCreate(
                    ['schedule_id' => $sampleSchedule->id, 'date' => $sampleDate->toDateString()],
                    [
                        'academic_year_id' => $academicYear->id,
                        'teacher_id' => $teachers[0]->id,
                        'subject_id' => $sampleSchedule->subject_id,
                        'classroom_id' => $sampleSchedule->classroom_id,
                        'start_period' => $sampleSchedule->start_period,
                        'end_period' => $sampleSchedule->end_period,
                        'topic' => 'Persamaan Linear Dua Variabel & Penerapannya',
                        'learning_activities' => 'Diskusi kelompok metode eliminasi-substitusi, latihan soal terbimbing, dan kuis refleksi.',
                        'notes' => 'Pembelajaran berjalan kondusif.',
                        'total_students_snapshot' => $classrooms[0]->activeStudents()->count(),
                        'is_substitute' => false,
                        'status' => JournalStatus::Verified,
                        'submitted_at' => $sampleDate->copy()->setTime(8, 35),
                        'verified_by' => $kepsek->id,
                        'verified_at' => $sampleDate->copy()->setTime(13, 15),
                    ]
                );

                $firstStudent = $classrooms[0]->students()->first();
                if ($firstStudent) {
                    JournalAttendance::query()->firstOrCreate(
                        ['teaching_journal_id' => $journal->id, 'student_id' => $firstStudent->id],
                        ['status' => AttendanceStatus::Sakit]
                    );
                }
            }
        }
    }
}
