<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Kepatuhan Mengajar Guru</title>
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
        'documentHeading' => 'REKAPITULASI KEPATUHAN MENGAJAR GURU',
        'documentSubline' => 'Periode: '.$startDate->translatedFormat('d F Y').' s.d. '.$endDate->translatedFormat('d F Y'),
    ])

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 30%;">Nama Guru & NIP</th>
                <th style="width: 11%;">Beban Jadwal</th>
                <th style="width: 11%;">Terisi</th>
                <th style="width: 11%;">ACC</th>
                <th style="width: 10%;">Deviasi</th>
                <th style="width: 11%;">Kepatuhan</th>
                <th style="width: 11%;">Terlambat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $row['teacher']->name }}</strong><br><span style="font-size: 8px; color: #6b7280;">NIP: {{ $row['teacher']->nip ?? '-' }}</span></td>
                    <td class="text-center">{{ $row['expected'] }}</td>
                    <td class="text-center">{{ $row['filled'] }}</td>
                    <td class="text-center">{{ $row['verified'] }}</td>
                    <td class="text-center">{{ $row['deviation'] }}</td>
                    <td class="text-center"><strong>{{ $row['percentage'] }}%</strong></td>
                    <td class="text-center">{{ $row['late_count'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center">Belum ada data guru.</td></tr>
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
