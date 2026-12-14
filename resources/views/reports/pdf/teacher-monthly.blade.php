<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jurnal Mengajar Bulanan — {{ $teacher->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 0; }
        .letterhead { width: 100%; border-bottom: 3px double #111827; padding-bottom: 8px; margin-bottom: 12px; }
        .letterhead td { vertical-align: middle; }
        .school-name { font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; }
        .school-meta { font-size: 9px; color: #374151; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 10px 0 6px; }
        .meta-table { width: 100%; margin-bottom: 10px; font-size: 10px; }
        .meta-table td { padding: 2px 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #374151; padding: 5px 6px; vertical-align: top; }
        table.data th { background-color: #e5e7eb; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .signature-block { width: 100%; margin-top: 22px; page-break-inside: avoid; }
        .signature-block td { vertical-align: top; }
        .qr-box { border: 1px solid #d1d5db; padding: 4px; display: inline-block; }
        .small-muted { font-size: 8px; color: #6b7280; }
    </style>
</head>
<body>
    @include('reports.pdf.partials.letterhead', [
        'setting' => $setting,
        'activeYear' => $activeYear,
        'pdfAssets' => $pdfAssets,
        'documentHeading' => 'LAPORAN JURNAL MENGAJAR BULANAN',
        'documentSubline' => 'Periode Bulan: '.$periodLabel,
    ])

    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Nama Guru</strong></td>
            <td style="width: 35%;">: {{ $teacher->name }}</td>
            <td style="width: 18%;"><strong>Periode Bulan</strong></td>
            <td style="width: 32%;">: {{ $periodLabel }}</td>
        </tr>
        <tr>
            <td><strong>NIP / NUPTK</strong></td>
            <td>: {{ $teacher->nip ?? '-' }}</td>
            <td><strong>Tahun Ajaran</strong></td>
            <td>: {{ $activeYear?->display_label ?? '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 9%;">Minggu / Tgl</th>
                <th style="width: 7%;">Rombel / Jam</th>
                <th style="width: 5%;">Pert.</th>
                <th style="width: 11%;">Mapel & KD/TP/ATP</th>
                <th style="width: 24%;">Materi Pokok & Kegiatan KBM</th>
                <th style="width: 16%;">Kehadiran & Absensi (S/I/A)</th>
                <th style="width: 15%;">Evaluasi, Kendala & Tindak Lanjut</th>
                <th style="width: 10%;">Validasi Kepsek</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($journals as $idx => $journal)
                @php $sum = $journal->attendanceSummary(); @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">
                        @if ($journal->week_number)
                            <div><strong>Mg ke-{{ $journal->week_number }}</strong></div>
                        @endif
                        <div>{{ $journal->date->format('d/m/Y') }}</div>
                    </td>
                    <td class="text-center">
                        <div><strong>{{ $journal->classroom?->name }}</strong></div>
                        <div class="small-muted">Jam {{ $journal->start_period }}–{{ $journal->end_period }}</div>
                    </td>
                    <td class="text-center"><strong>{{ $journal->meeting_number ?? '-' }}</strong></td>
                    <td>
                        <div><strong>{{ $journal->subject?->name }}</strong></div>
                        @if ($journal->learning_objective)
                            <div class="small-muted">{{ $journal->learning_objective }}</div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $journal->topic }}</strong><br>
                        <span class="small-muted">{{ $journal->learning_activities }}</span>
                    </td>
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
                            <div><strong>Kendala:</strong> {{ $journal->notes }}</div>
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
                    <td colspan="9" class="text-center" style="padding: 18px;">Tidak ada rekaman jurnal mengajar pada bulan ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature-block">
        <tr>
            <td style="width: 35%; text-align: center;">
                <div>Mengetahui/Menyetujui,</div>
                <div><strong>Kepala Sekolah</strong></div>
                <div style="margin: 8px 0;">
                    @if (! empty($pdfAssets['signature']))
                        <img src="{{ $pdfAssets['signature'] }}" alt="TTD" style="max-height: 55px; display: block; margin: 0 auto 4px;">
                    @else
                        <div style="height: 45px;"></div>
                    @endif
                </div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $setting->principal_name }}</div>
                <div>NIP. {{ $setting->principal_nip ?? '-' }}</div>
            </td>
            <td style="width: 30%; text-align: center;">
                <div class="qr-box">
                    <img src="{{ $qrCodeDataUri }}" alt="QR Validasi" style="width: 78px; height: 78px;">
                </div>
                <div class="small-muted" style="margin-top: 4px;">Pindai QR untuk verifikasi keabsahan dokumen elektronik</div>
            </td>
            <td style="width: 35%; text-align: center;">
                <div>{{ $setting->city ? $setting->city.', ' : '' }}{{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>Guru Mata Pelajaran</strong></div>
                <div style="height: 55px;"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $teacher->name }}</div>
                <div>NIP. {{ $teacher->nip ?? '-' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
