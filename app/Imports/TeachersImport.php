<?php

namespace App\Imports;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TeachersImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $email = trim((string) ($row['email'] ?? ''));
            $name = trim((string) ($row['nama'] ?? $row['name'] ?? ''));

            if ($email === '' || $name === '') {
                $this->skippedCount++;

                continue;
            }

            $existing = User::query()->where('email', $email)->first();

            // Never overwrite an Admin or Principal account via the Teacher Excel import.
            if ($existing && $existing->role !== UserRole::Guru) {
                $this->skippedCount++;

                continue;
            }

            $rawCode = trim((string) ($row['kode'] ?? $row['kd'] ?? $row['teacher_code'] ?? ''));
            $teacherCode = $rawCode !== '' ? strtoupper($rawCode) : ($existing?->teacher_code);

            $payload = [
                'name' => $name,
                'teacher_code' => $teacherCode,
                'nip' => trim((string) ($row['nip'] ?? '')) ?: null,
                'phone' => PhoneNormalizer::normalize((string) ($row['phone'] ?? $row['no_wa'] ?? '')),
                'role' => UserRole::Guru,
                'is_active' => true,
            ];

            if (! $existing) {
                $rawPassword = trim((string) ($row['password'] ?? 'password123'));
                $payload['password'] = Hash::make($rawPassword !== '' ? $rawPassword : 'password123');
                User::query()->create(['email' => $email, ...$payload]);
            } else {
                $existing->update($payload);
            }

            $this->importedCount++;
        }
    }
}
