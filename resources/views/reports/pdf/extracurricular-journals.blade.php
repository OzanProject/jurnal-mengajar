<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jurnal Ekstrakurikuler — {{ $extracurricular->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; margin: 0; }
        .meta-table { width: 100%; margin-bottom: 8px; font-size: 9.5px; }
        .meta-table td { padding: 2px 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data th, table.data td { border: 1px solid #374151; padding: 4px 5px; vertical-align: top; }
        table.data th { background-color: #e5e7eb; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .small-muted { font-size: 7.5px; color: #4b5563; }
        .sig { margin-top: 18px; width: 100%; page-break-inside: avoid; }
    </style>
</head>
<body>
    @include('reports.pdf.partials.letterhead', [
        'setting' => $setting,
        'activeYear' => $activeYear,
        'pdfAssets' => $pdfAssets,
        'documentHeading' => 'JURNAL KEGIATAN EKSTRAKURIKULER '.strtoupper($extracurricular->name),
        'documentSubline' => 'Periode: '.$startDate->translatedFormat('d F Y').' s.d. '.$endDate->translatedFormat('d F Y'),
        'compact' => true,
    ])

    <table class="meta-table">
        <tr>
            <td style="width: 16%;"><strong>Ekstrakurikuler</strong></td>
            <td style="width: 34%;">: {{ $extracurricular->name }} ({{ $extracurricular->category->label() }})</td>
            <td style="width: 16%;"><strong>Pembina / Pelatih</strong></td>
            <td style="width: 34%;">: {{ $extracurricular->coach_display_name }}</td>
        </tr>
        <tr>
            <td><strong>Jadwal Rutin</strong></td>
            <td>: {{ $extracurricular->schedule_summary }}</td>
            <td><strong>Lokasi Latihan</strong></td>
            <td>: {{ $extracurricular->location ?: '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 9%;">Tanggal / Waktu</th>
                <th style="width: 5%;">Pert.</th>
                <th style="width: 14%;">Materi &amp; Target Latihan</th>
                <th style="width: 24%;">Alur Kegiatan Latihan</th>
                <th style="width: 16%;">Kehadiran Anggota</th>
                <th style="width: 18%;">Evaluasi, Kendala &amp; Tindak Lanjut</th>
                <th style="width: 11%;">Validasi Kepsek</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($journals as $idx => $journal)
                @php $sum = $journal->attendanceSummary(); @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">
                        <div><strong>{{ $journal->date->format('d/m/Y') }}</strong></div>
                        <div class="small-muted">{{ $journal->time_range }}</div>
                    </td>
                    <td class="text-center"><strong>{{ $journal->meeting_number ?? '-' }}</strong></td>
                    <td>
                        <div><strong>{{ $journal->topic }}</strong></div>
                        @if ($journal->learning_objective)
                            <div class="small-muted">{{ $journal->learning_objective }}</div>
                        @endif
                    </td>
                    <td class="small-muted">{{ $journal->activities }}</td>
                    <td>
                        <div><strong>{{ $sum['percentage'] }}%</strong> ({{ $sum['hadir'] }}/{{ $sum['total'] }})</div>
                        <div class="small-muted">S:{{ $sum['sakit'] }} | I:{{ $sum['izin'] }} | A:{{ $sum['alpa'] }}</div>
                        @if ($journal->attendances->isNotEmpty())
                            <div class="small-muted">
                                @foreach ($journal->attendances as $att)
                                    • {{ $att->student?->name }} ({{ $att->status->value }})<br>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="small-muted">
                        @if ($journal->evaluation)
                            <div><strong>Eval:</strong> {{ $journal->evaluation }}</div>
                        @endif
                        @if ($journal->notes)
                            <div><strong>Catatan:</strong> {{ $journal->notes }}</div>
                        @endif
                        @if ($journal->follow_up)
                            <div><strong>Tindak Lanjut:</strong> {{ $journal->follow_up }}</div>
                        @endif
                        @if (! $journal->evaluation && ! $journal->notes && ! $journal->follow_up)
                            -
                        @endif
                    </td>
                    <td class="text-center">
                        <strong>{{ $journal->status->label() }}</strong>
                        @if ($journal->verified_at)
                            <div class="small-muted">{{ $journal->verified_at->format('d/m/Y') }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 16px;">Belum ada rekaman jurnal ekstrakurikuler pada periode ini.</td>
                </tr>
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
