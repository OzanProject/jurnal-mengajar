<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Kehadiran Ekstrakurikuler — {{ $extracurricular->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111827; margin: 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #374151; padding: 4px 6px; vertical-align: middle; }
        table.data th { background-color: #e5e7eb; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .sig { margin-top: 20px; width: 100%; page-break-inside: avoid; }
    </style>
</head>
<body>
    @include('reports.pdf.partials.letterhead', [
        'setting' => $setting,
        'activeYear' => $activeYear,
        'pdfAssets' => $pdfAssets,
        'documentHeading' => 'REKAP KEHADIRAN & PREDIKAT EKSTRAKURIKULER '.strtoupper($extracurricular->name),
        'documentSubline' => 'Periode: '.$startDate->translatedFormat('d F Y').' s.d. '.$endDate->translatedFormat('d F Y').' | Total Pertemuan Terlaksana: '.$totalSessions.' kali',
        'compact' => true,
    ])

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 12%;">NISN</th>
                <th style="width: 22%;">Nama Siswa</th>
                <th style="width: 5%;">L/P</th>
                <th style="width: 9%;">Kelas</th>
                <th style="width: 12%;">Jabatan</th>
                <th style="width: 5%;">H</th>
                <th style="width: 5%;">S</th>
                <th style="width: 5%;">I</th>
                <th style="width: 5%;">A</th>
                <th style="width: 7%;">Hadir %</th>
                <th style="width: 9%;">Predikat Rapor</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $row['nisn'] }}</td>
                    <td><strong>{{ $row['student_name'] }}</strong></td>
                    <td class="text-center">{{ $row['gender'] }}</td>
                    <td class="text-center">{{ $row['classroom_name'] }}</td>
                    <td class="text-center">{{ $row['role_title'] }}</td>
                    <td class="text-center">{{ $row['hadir'] }}</td>
                    <td class="text-center">{{ $row['sakit'] }}</td>
                    <td class="text-center">{{ $row['izin'] }}</td>
                    <td class="text-center"><strong>{{ $row['alpa'] }}</strong></td>
                    <td class="text-center"><strong>{{ $row['percentage'] }}%</strong></td>
                    <td class="text-center"><strong>{{ $row['predicate'] }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="12" class="text-center" style="padding: 14px;">Belum ada anggota aktif pada ekstrakurikuler ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td style="width: 50%; text-align: center;">
                <div>Mengetahui/Menyetujui,</div>
                <div><strong>Kepala Sekolah</strong></div>
                @if (! empty($pdfAssets['signature']))
                    <img src="{{ $pdfAssets['signature'] }}" alt="TTD" style="max-height: 46px; display: block; margin: 4px auto;">
                @else
                    <div style="height: 40px;"></div>
                @endif
                <div style="font-weight: bold; text-decoration: underline;">{{ $setting->principal_name }}</div>
                <div>NIP. {{ $setting->principal_nip ?? '-' }}</div>
            </td>
            <td style="width: 50%; text-align: center;">
                <div>{{ $setting->city ? $setting->city.', ' : '' }}{{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>Pembina {{ $extracurricular->name }}</strong></div>
                <div style="height: 44px;"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $extracurricular->coach?->name ?? ($extracurricular->external_coach_name ?: '( ........................................ )') }}</div>
                @if ($extracurricular->coach?->nip)
                    <div>NIP. {{ $extracurricular->coach->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
