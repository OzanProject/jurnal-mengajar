<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Ketidakhadiran Siswa</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        .letterhead { width: 100%; border-bottom: 3px double #111827; padding-bottom: 8px; margin-bottom: 12px; }
        .school-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 10px 0 4px; }
        .subtitle { text-align: center; font-size: 10px; margin-bottom: 12px; color: #4b5563; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #374151; padding: 5px 6px; }
        table.data th { background-color: #e5e7eb; text-align: center; }
        .text-center { text-align: center; }
        .sig { margin-top: 28px; width: 100%; }
    </style>
</head>
<body>
    @include('reports.pdf.partials.letterhead', [
        'setting' => $setting,
        'activeYear' => $activeYear,
        'pdfAssets' => $pdfAssets,
        'documentHeading' => 'REKAPITULASI KETIDAKHADIRAN SISWA',
        'documentSubline' => 'Periode: '.$startDate->translatedFormat('d F Y').' s.d. '.$endDate->translatedFormat('d F Y'),
    ])

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 14%;">NISN</th>
                <th style="width: 24%;">Nama Siswa</th>
                <th style="width: 12%;">Kelas</th>
                <th style="width: 21%;">Mata Pelajaran</th>
                <th style="width: 6%;">S</th>
                <th style="width: 6%;">I</th>
                <th style="width: 6%;">A</th>
                <th style="width: 6%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $row['nisn'] }}</td>
                    <td>{{ $row['student_name'] }}</td>
                    <td class="text-center">{{ $row['classroom_name'] }}</td>
                    <td>{{ $row['subject_name'] }}</td>
                    <td class="text-center">{{ $row['sakit'] }}</td>
                    <td class="text-center">{{ $row['izin'] }}</td>
                    <td class="text-center"><strong>{{ $row['alpa'] }}</strong></td>
                    <td class="text-center"><strong>{{ $row['total'] }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center">Tidak ada catatan ketidakhadiran siswa pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%; text-align: center;">
                <div>{{ $setting->city ? $setting->city.', ' : '' }}{{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>Kepala Sekolah</strong></div>
                @if (! empty($pdfAssets['signature']))
                    <img src="{{ $pdfAssets['signature'] }}" alt="TTD" style="max-height: 55px; display: block; margin: 6px auto;">
                @else
                    <div style="height: 50px;"></div>
                @endif
                <div style="font-weight: bold; text-decoration: underline;">{{ $setting->principal_name }}</div>
                <div>NIP. {{ $setting->principal_nip ?? '-' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
