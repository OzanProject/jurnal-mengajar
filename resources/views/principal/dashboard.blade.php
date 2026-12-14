@extends('adminlte::page')

@section('title', 'Dashboard Monitoring KBM')
@section('plugins.Chartjs', true)

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Dashboard Monitoring Real-Time KBM</h1>
            <small class="text-muted">{{ $selectedDate->translatedFormat('l, d F Y') }} • {{ $activeYear?->display_label ?? '-' }}</small>
        </div>
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="chart_scope" value="{{ $chartScope }}">
            <input type="hidden" name="chart_month" value="{{ $chartMonth }}">
            <input type="date" name="date" class="form-control form-control-sm" style="width: auto;" value="{{ $selectedDate->toDateString() }}" onchange="this.form.submit()">
            <a href="{{ route('kepsek.supervision.index', ['status' => 'submitted']) }}" class="btn btn-sm btn-warning text-nowrap">
                <i class="bi bi-clipboard2-check me-1"></i> Menunggu ACC ({{ $pendingVerificationCount }})
            </a>
            <a href="{{ route('kepsek.extracurricular-supervision.index') }}" class="btn btn-sm btn-outline-info text-nowrap">
                <i class="bi bi-trophy me-1"></i> Supervisi Ekskul
            </a>
        </form>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @if ($isHoliday)
        <div class="alert alert-info">
            <i class="bi bi-calendar-event me-2"></i>Tanggal <strong>{{ $selectedDate->translatedFormat('d F Y') }}</strong> merupakan Hari Libur Sekolah.
        </div>
    @endif

    @if ($todayDutyOfficers->isNotEmpty())
        <div class="bg-body-tertiary border rounded px-3 py-2 mb-3 small d-flex flex-wrap align-items-center gap-2">
            <span class="badge text-bg-info"><i class="bi bi-shield-check me-1"></i> Guru Piket ({{ $selectedDate->translatedFormat('l') }})</span>
            <span class="fw-semibold">{{ $todayDutyOfficers->pluck('teacher.name')->filter()->implode(' • ') }}</span>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary"><i class="bi bi-calendar-week"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Jadwal Hari Ini</span>
                    <span class="info-box-number">{{ $totalSchedules }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success"><i class="bi bi-check-circle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Jurnal Sudah Diisi</span>
                    <span class="info-box-number">{{ $filledCount }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-danger"><i class="bi bi-exclamation-circle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Belum Diisi / Jam Kosong</span>
                    <span class="info-box-number">{{ $unfilledCount }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-info"><i class="bi bi-graph-up-arrow"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Keterlaksanaan KBM</span>
                    <span class="info-box-number">{{ $completionPercent }}%</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4 align-items-start">
        <div class="col-lg-8">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h3 class="card-title"><i class="bi bi-table me-1"></i> Pemantauan Kelas &amp; Deteksi Jam Kosong</h3>
                    <span class="small text-muted ms-auto">
                        Absensi Hari Ini:
                        <span class="badge text-bg-info">S: {{ $attendanceStats['S'] }}</span>
                        <span class="badge text-bg-warning">I: {{ $attendanceStats['I'] }}</span>
                        <span class="badge text-bg-danger">A: {{ $attendanceStats['A'] }}</span>
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Jam Ke-</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Guru Pengampu</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($monitoringRows as $row)
                                    @php
                                        $schedule = $row['schedule'];
                                        $journal = $row['journal'];
                                    @endphp
                                    <tr class="{{ $row['is_filled'] ? '' : 'table-warning' }}">
                                        <td class="fw-semibold text-nowrap">{{ $schedule->period_range }}</td>
                                        <td><span class="badge badge-rombel">{{ $schedule->classroom?->name }}</span></td>
                                        <td>{{ $schedule->subject?->name }}</td>
                                        <td>
                                            {{ $schedule->teacher?->name }}
                                            @if ($journal && $journal->teacher_id !== $schedule->teacher_id)
                                                <div class="small text-primary">Digantikan: {{ $journal->teacher?->name }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($journal)
                                                <span class="badge {{ $journal->status->badgeClass() }}">{{ $journal->status->label() }}</span>
                                            @else
                                                <span class="badge text-bg-danger"><i class="bi bi-clock-history me-1"></i> Belum Diisi</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($journal)
                                                <a href="{{ route('kepsek.supervision.show', $journal) }}" class="btn btn-sm btn-outline-primary">Inspeksi</a>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada jadwal terdaftar pada hari ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-outline card-success shadow-sm">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-bar-chart-fill me-1"></i> Grafik Kepatuhan Guru (%)</h3>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-2 mb-3">
                        <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
                        <div class="col-6">
                            <select name="chart_scope" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="month" @selected($chartScope === 'month')>Bulanan</option>
                                <option value="semester" @selected($chartScope === 'semester')>Semester Berjalan</option>
                            </select>
                        </div>
                        @if ($chartScope === 'month')
                            <div class="col-6">
                                <input type="month" name="chart_month" class="form-control form-control-sm" value="{{ $chartMonth }}" onchange="this.form.submit()">
                            </div>
                        @endif
                    </form>
                    <div style="position: relative; height: 300px;">
                        <canvas id="teacherComplianceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('teacherComplianceChart');
    if (!ctx || typeof Chart === 'undefined') return;

    const chartData = @json($chartData);

    function getThemeChartColors() {
        const styles = getComputedStyle(document.documentElement);
        const textColor = styles.getPropertyValue('--bs-body-color').trim() || '#212529';
        const gridColor = styles.getPropertyValue('--bs-border-color').trim() || 'rgba(0,0,0,0.1)';
        return { textColor, gridColor };
    }

    const initialColors = getThemeChartColors();

    const chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Kepatuhan (%)',
                data: chartData.percentages,
                backgroundColor: chartData.percentages.map(v => v >= 85 ? 'rgba(25, 135, 84, 0.85)' : (v >= 60 ? 'rgba(255, 193, 7, 0.88)' : 'rgba(220, 53, 69, 0.85)')),
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    min: 0,
                    max: 100,
                    ticks: { color: initialColors.textColor, callback: v => v + '%' },
                    grid: { color: initialColors.gridColor }
                },
                y: {
                    ticks: { color: initialColors.textColor },
                    grid: { color: initialColors.gridColor }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (context) => {
                            const idx = context.dataIndex;
                            return ` ${context.raw}% (${chartData.filled[idx]}/${chartData.expected[idx]} jadwal)`;
                        }
                    }
                }
            }
        }
    });

    const themeObserver = new MutationObserver(() => {
        const colors = getThemeChartColors();
        chartInstance.options.scales.x.ticks.color = colors.textColor;
        chartInstance.options.scales.x.grid.color = colors.gridColor;
        chartInstance.options.scales.y.ticks.color = colors.textColor;
        chartInstance.options.scales.y.grid.color = colors.gridColor;
        chartInstance.update('none');
    });

    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-bs-theme']
    });
});
</script>
@stop
