<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Siswa Sering Bolos (Alpa)</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111827; margin: 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #374151; padding: 4px 6px; vertical-align: top; }
        table.data th { background-color: #e5e7eb; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .risk-danger { color: #b91c1c; font-weight: bold; }
        .risk-warning { color: #b45309; font-weight: bold; }
        .risk-info { color: #1d4ed8; font-weight: bold; }
        .small-muted { font-size: 8px; color: #4b5563; }
        .sig { margin-top: 22px; width: 100%; page-break-inside: avoid; }
    </style>
</head>
<body>
    @php
        $subParts = [
            'Periode: '.$startDate->translatedFormat('d F Y').' s.d. '.$endDate->translatedFormat('d F Y'),
            $selectedClassroom ? 'Kelas: '.$selectedClassroom->name : 'Semua Kelas',
            'Minimal Alpa: ≥ '.$minAlpa.' sesi',
        ];
        if (! empty($periodFrom) || ! empty($periodTo)) {
            $subParts[] = 'Jam Pelajaran: Jam ke-'.($periodFrom ?? 1).' s.d. Jam ke-'.($periodTo ?? 'akhir');
        }
    @endphp

    @include('reports.pdf.partials.letterhead', [
        'setting' => $setting,
        'activeYear' => $activeYear,
        'pdfAssets' => $pdfAssets,
        'documentHeading' => 'LAPORAN PERINGKAT SISWA SERING BOLOS (ALPA) & PERINGATAN DINI',
        'documentSubline' => implode(' | ', $subParts),
        'compact' => true,
    ])

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 10%;">NISN</th>
                <th style="width: 17%;">Nama Siswa</th>
                <th style="width: 8%;">Kelas</th>
                <th style="width: 14%;">Wali Kelas &amp; WA Ortu</th>
                <th style="width: 9%;">Alpa (Sesi / Hari)</th>
                <th style="width: 6%;">S / I</th>
                <th style="width: 15%;">Mapel Sering Dibolos</th>
                <th style="width: 7%;">Terakhir Alpa</th>
                <th style="width: 10%;">Status Risiko</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                @php
                    $riskClass = match ($row['risk_badge']) {
                        'text-bg-danger' => 'risk-danger',
                        'text-bg-warning' => 'risk-warning',
                        default => 'risk-info',
                    };
                @endphp
                <tr>
                    <td class="text-center"><strong>#{{ $idx + 1 }}</strong></td>
                    <td class="text-center">{{ $row['nisn'] }}</td>
                    <td>
                        <strong>{{ $row['student_name'] }}</strong>
                        <span class="small-muted">({{ $row['gender'] }})</span>
                    </td>
                    <td class="text-center"><strong>{{ $row['classroom_name'] }}</strong></td>
                    <td>
                        <div>{{ $row['homeroom_teacher_name'] }}</div>
                        @if ($row['parent_phone'])
                            <div class="small-muted">WA Ortu: {{ $row['parent_phone'] }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        <strong class="risk-danger">{{ $row['alpa_sessions'] }} sesi</strong>
                        <div class="small-muted">{{ $row['alpa_days'] }} hari</div>
                    </td>
                    <td class="text-center">{{ $row['sakit'] }} / {{ $row['izin'] }}</td>
                    <td class="small-muted">{{ $row['subjects_skipped'] }}</td>
                    <td class="text-center">{{ $row['last_alpa_date'] ?? '-' }}</td>
                    <td class="text-center"><span class="{{ $riskClass }}">{{ $row['risk_level'] }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 16px;">Tidak ada siswa dengan catatan Alpa (bolos) sesuai filter periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%; text-align: center;">
                <div>{{ $setting->city ? $setting->city.', ' : '' }}{{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>Kepala Sekolah</strong></div>
                @if (! empty($pdfAssets['signature']))
                    <img src="{{ $pdfAssets['signature'] }}" alt="TTD" style="max-height: 48px; display: block; margin: 6px auto;">
                @else
                    <div style="height: 42px;"></div>
                @endif
                <div style="font-weight: bold; text-decoration: underline;">{{ $setting->principal_name }}</div>
                <div>NIP. {{ $setting->principal_nip ?? '-' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
