<?php

namespace App\Imports;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class CoachesImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    public function __construct(private readonly ?int $academicYearId = null) {}

    public function collection(Collection $rows): void
    {
        $yearId = $this->academicYearId ?? AcademicYear::active()?->id;

        /** @var array<string, Extracurricular> $ekskulLookup */
        $ekskulLookup = [];
        if ($yearId) {
            foreach (Extracurricular::query()->where('academic_year_id', $yearId)->get() as $ekskul) {
                /** @var Extracurricular $ekskul */
                $ekskulLookup[strtolower(trim($ekskul->code))] = $ekskul;
                $ekskulLookup[strtolower(trim($ekskul->name))] = $ekskul;
            }
        }

        foreach ($rows as $row) {
            $email = trim((string) ($row['email'] ?? ''));
            $name = trim((string) ($row['nama'] ?? $row['nama_pembina'] ?? $row['name'] ?? ''));

            if ($email === '' || $name === '') {
                $this->skippedCount++;

                continue;
            }

            $existing = User::query()->where('email', $email)->first();

            // Never overwrite Admin, Principal, or Teacher accounts via external Coach import.
            if ($existing && $existing->role !== UserRole::Pembina) {
                $this->skippedCount++;

                continue;
            }

            $institution = trim((string) (
                $row['instansi']
                ?? $row['asal_instansi']
                ?? $row['spesialisasi']
                ?? $row['coach_institution']
                ?? ''
            ));

            $payload = [
                'name' => mb_substr($name, 0, 255),
                'phone' => PhoneNormalizer::normalize((string) ($row['no_wa'] ?? $row['phone'] ?? '')),
                'coach_institution' => $institution !== '' ? mb_substr($institution, 0, 150) : null,
                'role' => UserRole::Pembina,
                'is_active' => true,
            ];

            if (! $existing) {
                $rawPassword = trim((string) ($row['password'] ?? 'password123'));
                $payload['password'] = Hash::make($rawPassword !== '' ? $rawPassword : 'password123');
                $coach = User::query()->create(['email' => $email, ...$payload]);
            } else {
                $existing->update($payload);
                $coach = $existing;
            }

            $rawEkskul = trim((string) ($row['ekskul'] ?? $row['kode_ekskul'] ?? $row['ekstrakurikuler'] ?? ''));
            if ($rawEkskul !== '' && $ekskulLookup !== []) {
                $tokens = preg_split('/[,;|]+/', $rawEkskul) ?: [];
                foreach ($tokens as $token) {
                    $key = strtolower(trim($token));
                    if ($key !== '' && isset($ekskulLookup[$key])) {
                        $ekskul = $ekskulLookup[$key];
                        $ekskul->coaches()->syncWithoutDetaching([
                            $coach->id => ['coach_role' => 'Pembina Eksternal'],
                        ]);
                        if (! $ekskul->coach_id) {
                            $ekskul->update(['coach_id' => $coach->id]);
                        }
                    }
                }
            }

            $this->importedCount++;
        }
    }
}
