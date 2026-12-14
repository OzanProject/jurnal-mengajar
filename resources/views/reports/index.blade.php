@extends('adminlte::page')

@section('title', 'Pusat Laporan & Export')

@section('content_header')
    <h1 class="h4 mb-0 fw-semibold">Pusat Laporan Resmi (PDF & Excel)</h1>
@stop

@section('content')
    @include('partials.alerts')

    @if (! $user->isPembina())
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card card-outline card-danger shadow-sm h-100 d-flex flex-column">
                <div class="card-header"><h3 class="card-title"><i class="bi bi-file-earmark-pdf me-1"></i> Jurnal Bulanan Guru (PDF Resmi)</h3></div>
                <form action="{{ route('reports.teacher-monthly.pdf') }}" method="GET" target="_blank" class="d-flex flex-column flex-grow-1">
                    <div class="card-body flex-grow-1">
                        <p class="small text-muted">Tata letak tabular standar dinas pendidikan lengkap dengan kop sekolah, QR Code verifikasi, dan tanda tangan Kepala Sekolah.</p>
                        @if (! $user->isGuru())
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Pilih Guru</label>
                                <select name="teacher_id" class="form-select" required>
                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Periode Bulan</label>
                            <input type="month" name="month" class="form-control" value="{{ $month }}" required>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-danger w-100"><i class="bi bi-printer me-1"></i> Cetak / Unduh PDF</button>
                    </div>
                </form>
            </div>
        </div>

        @if (! $user->isGuru())
            <div class="col-lg-4">
                <div class="card card-outline card-success shadow-sm h-100 d-flex flex-column">
                    <div class="card-header"><h3 class="card-title"><i class="bi bi-clipboard-data me-1"></i> Rekap Kepatuhan Guru</h3></div>
                    <form action="{{ route('reports.teacher-compliance') }}" method="GET" target="_blank" class="d-flex flex-column flex-grow-1">
                        <div class="card-body flex-grow-1">
                            <p class="small text-muted">Membandingkan beban mengajar seharusnya (di luar hari libur) terhadap jurnal terisi, deviasi, persentase, dan keterlambatan.</p>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Preset Waktu Cepat</label>
                                <select class="form-select form-select-sm report-preset-select" data-from="#compDateFrom" data-to="#compDateTo">
                                    @foreach ($datePresets as $key => $preset)
                                        <option value="{{ $key }}" data-from="{{ $preset['from'] }}" data-to="{{ $preset['to'] }}" @selected($key === 'this_month')>{{ $preset['label'] }}</option>
                                    @endforeach
                                    <option value="custom">Kustom Tanggal</option>
                                </select>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Dari Tanggal</label>
                                    <input type="date" id="compDateFrom" name="date_from" class="form-control form-control-sm report-custom-date" value="{{ now()->startOfMonth()->toDateString() }}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Sampai Tanggal</label>
                                    <input type="date" id="compDateTo" name="date_to" class="form-control form-control-sm report-custom-date" value="{{ now()->toDateString() }}" required>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer d-flex gap-2">
                            <button type="submit" name="format" value="pdf" class="btn btn-outline-danger flex-fill"><i class="bi bi-file-pdf me-1"></i> PDF</button>
                            <button type="submit" name="format" value="excel" class="btn btn-success flex-fill"><i class="bi bi-file-earmark-excel me-1"></i> Excel</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-outline card-warning shadow-sm h-100 d-flex flex-column">
                    <div class="card-header"><h3 class="card-title"><i class="bi bi-person-x me-1"></i> Rekap Ketidakhadiran Siswa</h3></div>
                    <form action="{{ route('reports.student-attendance') }}" method="GET" target="_blank" class="d-flex flex-column flex-grow-1">
                        <div class="card-body flex-grow-1">
                            <p class="small text-muted">Laporan komparatif S/I/A per kelas dan mata pelajaran untuk deteksi siswa dengan akumulasi absen tinggi.</p>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Preset Waktu Cepat</label>
                                <select class="form-select form-select-sm report-preset-select" data-from="#attDateFrom" data-to="#attDateTo">
                                    @foreach ($datePresets as $key => $preset)
                                        <option value="{{ $key }}" data-from="{{ $preset['from'] }}" data-to="{{ $preset['to'] }}" @selected($key === 'this_month')>{{ $preset['label'] }}</option>
                                    @endforeach
                                    <option value="custom">Kustom Tanggal</option>
                                </select>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Dari</label>
                                    <input type="date" id="attDateFrom" name="date_from" class="form-control form-control-sm report-custom-date" value="{{ now()->startOfMonth()->toDateString() }}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Sampai</label>
                                    <input type="date" id="attDateTo" name="date_to" class="form-control form-control-sm report-custom-date" value="{{ now()->toDateString() }}" required>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Kelas (Opsional)</label>
                                <select name="classroom_id" class="form-select form-select-sm">
                                    <option value="">Semua Kelas</option>
                                    @foreach ($classrooms as $classroom)
                                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Mata Pelajaran (Opsional)</label>
                                <select name="subject_id" class="form-select form-select-sm">
                                    <option value="">Semua Mapel</option>
                                    @foreach ($subjects as $subject)
                                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="card-footer d-flex gap-2">
                            <button type="submit" name="format" value="pdf" class="btn btn-outline-danger flex-fill"><i class="bi bi-file-pdf me-1"></i> PDF</button>
                            <button type="submit" name="format" value="excel" class="btn btn-success flex-fill"><i class="bi bi-file-earmark-excel me-1"></i> Excel</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
    @endif

    {{-- Laporan Ekstrakurikuler (Jurnal PDF & Rekap Kehadiran/Predikat Rapor) --}}
    @if ($extracurriculars->isNotEmpty())
        <div class="card card-outline card-info shadow-sm mt-4">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-trophy-fill text-info me-1"></i> Laporan Kegiatan Ekstrakurikuler (Jurnal &amp; Predikat Rapor)</h3>
            </div>
            <form action="{{ route('reports.extracurricular') }}" method="GET" target="_blank">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Pilih Ekstrakurikuler</label>
                            <select name="extracurricular_id" class="form-select form-select-sm" required>
                                @foreach ($extracurriculars as $ekskul)
                                    <option value="{{ $ekskul->id }}">{{ $ekskul->name }} ({{ $ekskul->category->label() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Jenis Laporan</label>
                            <select name="type" class="form-select form-select-sm">
                                <option value="journal">Buku Jurnal Kegiatan (PDF Resmi)</option>
                                <option value="attendance">Rekap Kehadiran &amp; Predikat Rapor</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ now()->startOfMonth()->toDateString() }}" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <button type="submit" name="format" value="pdf" class="btn btn-sm btn-outline-danger flex-fill"><i class="bi bi-file-pdf me-1"></i> PDF</button>
                            <button type="submit" name="format" value="excel" class="btn btn-sm btn-success flex-fill" title="Export Excel (Rekap Kehadiran)"><i class="bi bi-file-earmark-excel me-1"></i> Excel</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    @endif

    {{-- Laporan & Peringkat Siswa Sering Bolos (Alpa) --}}
    @if (! $user->isPembina())
    <div class="card card-outline card-danger shadow-sm mt-4" id="laporan-bolos">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h3 class="card-title mb-0">
                    <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>
                    Laporan Siswa Sering Bolos (Alpa) &amp; Peringatan Dini
                </h3>
                <div class="small text-muted">
                    Peringkat siswa berdasarkan akumulasi <strong>Alpa (tanpa keterangan)</strong> untuk tindak lanjut Wali Kelas, Guru BK, dan panggilan orang tua.
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 ms-auto">
                <a
                    href="{{ route('reports.frequent-truants', ['date_from' => $truantDateFrom, 'date_to' => $truantDateTo, 'classroom_id' => $truantClassroomId, 'min_alpa' => $truantMinAlpa, 'period_from' => $truantPeriodFrom, 'period_to' => $truantPeriodTo, 'format' => 'pdf']) }}"
                    target="_blank"
                    class="btn btn-sm btn-outline-danger"
                >
                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                </a>
                <a
                    href="{{ route('reports.frequent-truants', ['date_from' => $truantDateFrom, 'date_to' => $truantDateTo, 'classroom_id' => $truantClassroomId, 'min_alpa' => $truantMinAlpa, 'period_from' => $truantPeriodFrom, 'period_to' => $truantPeriodTo, 'format' => 'excel']) }}"
                    class="btn btn-sm btn-success"
                >
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </a>
            </div>
        </div>

        <div class="card-body border-bottom">
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <div class="border rounded p-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Siswa Tercatat Bolos</span>
                        <span class="badge text-bg-secondary fs-6">{{ $truantSummary['students'] }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Status Kritis (Perlu Panggilan Ortu / SP)</span>
                        <span class="badge text-bg-danger fs-6">{{ $truantSummary['critical'] }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Total Kejadian Alpa (Sesi Jam)</span>
                        <span class="badge text-bg-warning fs-6">{{ $truantSummary['total_alpa'] }}</span>
                    </div>
                </div>
            </div>

            {{-- Preset Periode Cepat + Kustom Waktu --}}
            <div class="d-flex flex-wrap align-items-center gap-1 mb-3">
                <span class="small fw-semibold text-muted me-1"><i class="bi bi-clock-history me-1"></i>Periode Cepat:</span>
                @foreach ($datePresets as $presetKey => $preset)
                    <a
                        href="{{ route('reports.index', ['truant_preset' => $presetKey, 'truant_classroom_id' => $truantClassroomId, 'min_alpa' => $truantMinAlpa, 'period_from' => $truantPeriodFrom, 'period_to' => $truantPeriodTo]) }}#laporan-bolos"
                        class="btn btn-sm {{ $truantPreset === $presetKey ? 'btn-danger' : 'btn-outline-secondary' }} py-0 px-2"
                    >
                        {{ $preset['label'] }}
                    </a>
                @endforeach
                <span class="badge {{ $truantPreset === 'custom' ? 'text-bg-primary' : 'badge-neutral' }} ms-1">
                    <i class="bi bi-calendar-range me-1"></i>Kustom Waktu
                </span>
            </div>

            <form method="GET" action="{{ route('reports.index') }}#laporan-bolos" id="truantFilterForm" class="row g-2 align-items-end">
                <input type="hidden" name="truant_preset" id="truantPresetInput" value="custom">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                    <input type="date" name="truant_date_from" class="form-control form-control-sm" value="{{ $truantDateFrom }}" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                    <input type="date" name="truant_date_to" class="form-control form-control-sm" value="{{ $truantDateTo }}" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Dari Jam Ke- (Opsional)</label>
                    <select name="period_from" class="form-select form-select-sm">
                        <option value="">Semua Jam</option>
                        @foreach ($lessonPeriods as $period)
                            <option value="{{ $period->period_number }}" @selected($truantPeriodFrom === $period->period_number)>
                                Jam {{ $period->period_number }} ({{ $period->time_range }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Sampai Jam Ke-</label>
                    <select name="period_to" class="form-select form-select-sm">
                        <option value="">Semua Jam</option>
                        @foreach ($lessonPeriods as $period)
                            <option value="{{ $period->period_number }}" @selected($truantPeriodTo === $period->period_number)>
                                Jam {{ $period->period_number }} ({{ $period->time_range }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Filter Kelas</label>
                    <select name="truant_classroom_id" class="form-select form-select-sm">
                        <option value="">Semua Kelas</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($truantClassroomId === $classroom->id)>{{ $classroom->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Minimal Alpa</label>
                    <select name="min_alpa" class="form-select form-select-sm">
                        @foreach ([1, 2, 3, 5, 10] as $threshold)
                            <option value="{{ $threshold }}" @selected($truantMinAlpa === $threshold)>≥ {{ $threshold }} sesi</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                    <small class="text-muted">
                        Periode aktif: <strong>{{ \Carbon\Carbon::parse($truantDateFrom)->translatedFormat('d M Y') }}</strong> s.d. <strong>{{ \Carbon\Carbon::parse($truantDateTo)->translatedFormat('d M Y') }}</strong>
                        @if ($truantPeriodFrom || $truantPeriodTo)
                            • Filter Jam: <strong>Jam ke-{{ $truantPeriodFrom ?? 1 }} s.d. Jam ke-{{ $truantPeriodTo ?? 'akhir' }}</strong>
                        @endif
                    </small>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-danger">
                            <i class="bi bi-funnel me-1"></i> Terapkan Kustom Waktu
                        </button>
                        <a href="{{ route('reports.index') }}#laporan-bolos" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 56px;" class="text-center">Rank</th>
                            <th>Siswa &amp; NISN</th>
                            <th>Kelas &amp; Wali Kelas</th>
                            <th class="text-center">Alpa (Bolos)</th>
                            <th class="text-center">S / I</th>
                            <th>Mapel Sering Dibolos</th>
                            <th class="text-center">Terakhir Alpa</th>
                            <th>Kategori Risiko</th>
                            <th class="text-end">Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($truants as $row)
                            <tr>
                                <td class="text-center">
                                    <span class="badge {{ $loop->iteration <= 3 ? 'text-bg-danger' : 'badge-neutral' }}">
                                        #{{ $loop->iteration }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $row['student_name'] }} <span class="badge {{ $row['gender'] === 'L' ? 'text-bg-primary' : 'text-bg-danger' }} ms-1">{{ $row['gender'] }}</span></div>
                                    <small class="text-muted font-monospace">NISN: {{ $row['nisn'] }}</small>
                                </td>
                                <td>
                                    <span class="badge badge-rombel">{{ $row['classroom_name'] }}</span>
                                    <div class="small text-muted mt-1">Wali: {{ $row['homeroom_teacher_name'] }}</div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge text-bg-danger">{{ $row['alpa_sessions'] }} sesi</span>
                                    <div class="small text-muted">{{ $row['alpa_days'] }} hari</div>
                                </td>
                                <td class="text-center small text-nowrap">
                                    <span class="badge text-bg-info">S: {{ $row['sakit'] }}</span>
                                    <span class="badge text-bg-warning">I: {{ $row['izin'] }}</span>
                                </td>
                                <td class="small">{{ $row['subjects_skipped'] }}</td>
                                <td class="text-center small text-nowrap">{{ $row['last_alpa_date'] ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $row['risk_badge'] }}">{{ $row['risk_level'] }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($row['parent_phone'])
                                        @php
                                            $waText = urlencode("Yth. Bapak/Ibu Orang Tua/Wali dari {$row['student_name']} ({$row['classroom_name']}), kami menginformasikan bahwa ananda tercatat Alpa sebanyak {$row['alpa_sessions']} sesi ({$row['alpa_days']} hari) pada periode {$truantDateFrom} s.d. {$truantDateTo}. Mohon konfirmasi dan kerja samanya untuk pembinaan.");
                                        @endphp
                                        <a href="https://wa.me/{{ $row['parent_phone'] }}?text={{ $waText }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success" title="Hubungi WA Orang Tua ({{ $row['parent_phone'] }})">
                                            <i class="bi bi-whatsapp me-1"></i> WA Ortu
                                        </a>
                                    @else
                                        <span class="text-muted small">No. WA Ortu kosong</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="bi bi-check-circle text-success me-1"></i>
                                    Tidak ada siswa yang tercatat Alpa (bolos) pada periode dan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <div>
                Kriteria risiko: <span class="badge text-bg-info">Pantau</span> (1–2 sesi / 1 hari),
                <span class="badge text-bg-warning">Waspada</span> (≥ 3 sesi atau ≥ 2 hari),
                <span class="badge text-bg-danger">Kritis</span> (≥ 5 sesi atau ≥ 3 hari).
            </div>
            <div>Menampilkan <strong>{{ $truants->count() }}</strong> siswa</div>
        </div>
    </div>
    @endif
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.report-preset-select').forEach(function (select) {
        const fromInput = document.querySelector(select.dataset.from);
        const toInput = document.querySelector(select.dataset.to);

        select.addEventListener('change', function () {
            const opt = select.options[select.selectedIndex];
            if (opt && opt.dataset.from && opt.dataset.to) {
                if (fromInput) fromInput.value = opt.dataset.from;
                if (toInput) toInput.value = opt.dataset.to;
            }
        });

        [fromInput, toInput].forEach(function (input) {
            if (!input) return;
            input.addEventListener('change', function () {
                select.value = 'custom';
            });
        });
    });
});
</script>
@stop
