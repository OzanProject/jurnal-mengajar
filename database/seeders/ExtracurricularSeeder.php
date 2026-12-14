<?php

namespace Database\Seeders;

use App\Enums\ExtracurricularCategory;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExtracurricularSeeder extends Seeder
{
    public function run(): void
    {
        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            return;
        }

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->values();

        $defaults = [
            [
                'code' => 'PRAMUKA',
                'name' => 'Pramuka',
                'category' => ExtracurricularCategory::Wajib,
                'schedule_day' => 5,
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'location' => 'Lapangan Utama Sekolah',
                'description' => 'Kegiatan kepramukaan wajib untuk pembentukan karakter, kedisiplinan, dan kemandirian peserta didik.',
            ],
            [
                'code' => 'PASKIBRA',
                'name' => 'Paskibra',
                'category' => ExtracurricularCategory::Pilihan,
                'schedule_day' => 6,
                'start_time' => '08:00:00',
                'end_time' => '10:30:00',
                'location' => 'Lapangan Upacara',
                'description' => 'Latihan peraturan baris-berbaris (PBB), tata upacara bendera, dan kepemimpinan.',
            ],
            [
                'code' => 'PMR',
                'name' => 'PMR (Palang Merah Remaja)',
                'category' => ExtracurricularCategory::Pilihan,
                'schedule_day' => 3,
                'start_time' => '14:30:00',
                'end_time' => '16:00:00',
                'location' => 'Ruang UKS & Aula',
                'description' => 'Pendidikan kepalangmerahan, pertolongan pertama gawat darurat (PPGD), dan kesehatan remaja.',
            ],
            [
                'code' => 'FUTSAL',
                'name' => 'Futsal',
                'category' => ExtracurricularCategory::Pilihan,
                'schedule_day' => 4,
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'location' => 'Lapangan Futsal Sekolah',
                'description' => 'Pembinaan teknik dasar, taktik permainan, sportivitas, dan kebugaran jasmani futsal.',
            ],
        ];

        foreach ($defaults as $idx => $item) {
            $coach = $teachers->isNotEmpty() ? $teachers[$idx % $teachers->count()] : null;

            Extracurricular::query()->firstOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'code' => $item['code'],
                ],
                [
                    'name' => $item['name'],
                    'category' => $item['category'],
                    'coach_id' => $coach?->id,
                    'schedule_day' => $item['schedule_day'],
                    'start_time' => $item['start_time'],
                    'end_time' => $item['end_time'],
                    'location' => $item['location'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
