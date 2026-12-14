<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Sistem Blok — {{ $setting->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111827; margin: 0; }
        .letterhead { width: 100%; border-bottom: 2px double #111827; padding-bottom: 5px; margin-bottom: 8px; }
        .school-name { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .doc-sub { font-size: 9px; font-weight: bold; }
        .layout-table { width: 100%; border-collapse: collapse; }
        .layout-table > tbody > tr > td { vertical-align: top; }
        table.matrix { width: 100%; border-collapse: collapse; }
        table.matrix th, table.matrix td { border: 1px solid #374151; padding: 2px 3px; text-align: center; }
        table.matrix th { background: #e5e7eb; font-weight: bold; font-size: 7.5px; }
        table.side { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.side th, table.side td { border: 1px solid #374151; padding: 2px 4px; font-size: 7.5px; }
        table.side th { background: #e5e7eb; text-align: center; }
        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .day-cell { font-weight: bold; background: #f3f4f6; letter-spacing: 0.5px; }
        .break-row td { background: #f3f4f6; color: #374151; font-weight: bold; font-style: italic; font-size: 7px; }
        .sig-table { width: 100%; margin-top: 14px; page-break-inside: avoid; }
    </style>
</head>
<body>
    @include('reports.pdf.partials.letterhead', [
        'setting' => $setting,
        'activeYear' => $activeYear,
        'pdfAssets' => $pdfAssets,
        'documentHeading' => 'JADWAL PELAJARAN',
        'compact' => true,
    ])

    <table class="layout-table">
        <tr>
            <td style="width: 72%; padding-right: 8px;">
                <table class="matrix">
                    <thead>
                        <tr>
                            <th style="width: 50px;">HARI</th>
                            <th style="width: 26px;">JAM</th>
                            <th style="width: 66px;">WAKTU</th>
                            @foreach ($matrix['classrooms'] as $classroom)
                                <th>{{ $classroom->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matrix['days'] as $dayNum => $dayInfo)
                            @foreach ($dayInfo['periods'] as $idx => $pNum)
                                <tr>
                                    @if ($idx === 0)
                                        <td rowspan="{{ $dayInfo['row_count'] }}" class="day-cell">{{ strtoupper($dayInfo['day_name']) }}</td>
                                    @endif
                                    <td>{{ $pNum }}</td>
                                    <td style="white-space: nowrap;">{{ $dayInfo['time_ranges'][$pNum] ?? '-' }}</td>
                                    @foreach ($matrix['classrooms'] as $classroom)
                                        @php
                                            $sched = $matrix['cells'][$dayNum][$pNum][$classroom->id] ?? null;
                                            $pal = $sched?->teacher?->matrixColorPalette();
                                        @endphp
                                        @if ($sched && $pal)
                                            <td style="background-color: {{ $pal['bg'] }}; color: {{ $pal['text'] }}; font-weight: bold;">
                                                {{ $sched->matrix_code }}
                                            </td>
                                        @else
                                            <td style="color: #9ca3af;">—</td>
                                        @endif
                                    @endforeach
                                </tr>
                                @if (isset($dayInfo['breaks_after'][$pNum]))
                                    @php $brk = $dayInfo['breaks_after'][$pNum]; @endphp
                                    <tr class="break-row">
                                        <td>—</td>
                                        <td style="white-space: nowrap;">{{ $brk['time_range'] }}</td>
                                        <td colspan="{{ max(1, $matrix['classrooms']->count()) }}">
                                            {{ $brk['label'] }} ({{ $brk['minutes'] }} menit)
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </td>

            <td style="width: 28%;">
                <table class="side">
                    <thead>
                        <tr>
                            <th class="text-left">NAMA / PENGAJAR</th>
                            <th style="width: 28px;">KD.</th>
                            <th style="width: 30px;">JAM</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matrix['teacher_loads'] as $row)
                            @php $pal = $row['teacher']->matrixColorPalette(); @endphp
                            <tr>
                                <td class="text-left">{{ $row['teacher']->name }}</td>
                                <td class="text-center" style="background-color: {{ $pal['bg'] }}; color: {{ $pal['text'] }}; font-weight: bold;">{{ $row['code'] }}</td>
                                <td class="text-center"><strong>{{ $row['total_jp'] }}</strong></td>
                            </tr>
                        @endforeach
                        <tr style="background: #e5e7eb; font-weight: bold;">
                            <td colspan="2" class="text-center">JUMLAH</td>
                            <td class="text-center">{{ $matrix['grand_total_jp'] }}</td>
                        </tr>
                    </tbody>
                </table>

                <table class="side">
                    <thead>
                        <tr>
                            <th class="text-left">MATA PELAJARAN</th>
                            <th style="width: 44px;">KD.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matrix['subjects'] as $subject)
                            <tr>
                                <td class="text-left">{{ $subject->name }}</td>
                                <td class="text-center"><strong>{{ $subject->code }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table class="side">
                    <thead>
                        <tr>
                            <th class="text-left">WALI KELAS</th>
                            <th style="width: 52px;">KELAS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matrix['classrooms'] as $classroom)
                            <tr>
                                <td class="text-left">{{ $classroom->homeroomTeacher?->name ?? '-' }}</td>
                                <td class="text-center"><strong>{{ $classroom->name }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($matrix['duty_by_day']->isNotEmpty())
                    <table class="side">
                        <thead>
                            <tr>
                                <th class="text-left">JADWAL PIKET</th>
                                <th style="width: 48px;">HARI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matrix['duty_by_day'] as $dayNum => $duties)
                                <tr>
                                    <td class="text-left">{{ $duties->pluck('teacher.name')->filter()->implode(', ') }}</td>
                                    <td class="text-center"><strong>{{ \App\Models\TeachingSchedule::DAY_NAMES[$dayNum] ?? '-' }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </td>
        </tr>
    </table>

    <table class="sig-table">
        <tr>
            <td style="width: 50%; text-align: center;">
                <div>Mengetahui/Menyetujui,</div>
                <div><strong>Kepala Sekolah</strong></div>
                @if (! empty($pdfAssets['signature']))
                    <img src="{{ $pdfAssets['signature'] }}" alt="TTD" style="max-height: 42px; display: block; margin: 4px auto;">
                @else
                    <div style="height: 36px;"></div>
                @endif
                <div style="font-weight: bold; text-decoration: underline;">{{ $setting->principal_name }}</div>
                <div>NIP. {{ $setting->principal_nip ?? '-' }}</div>
            </td>
            <td style="width: 50%; text-align: center;">
                <div>{{ $setting->city ? $setting->city.', ' : '' }}{{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>PKS Kurikulum</strong></div>
                <div style="height: 36px;"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $setting->curriculum_head_name ?: '( ................................................ )' }}</div>
                @if ($setting->curriculum_head_nip)
                    <div>NIP/NUPTK. {{ $setting->curriculum_head_nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
