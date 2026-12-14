@extends('adminlte::page')

@section('title', 'Jadwal Mengajar KBM')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Master Jadwal Mengajar KBM</h1>
            <small class="text-muted">Tahun Ajaran Aktif: <strong>{{ $activeYear?->display_label ?? 'Belum Aktif' }}</strong></small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="Mode Tampilan">
                <a href="{{ route('admin.schedules.index', ['view' => 'list']) }}" class="btn {{ $viewMode === 'list' ? 'btn-primary' : 'btn-outline-primary' }}">
                    <i class="bi bi-list-ul me-1"></i> Daftar
                </a>
                <a href="{{ route('admin.schedules.index', ['view' => 'matrix']) }}" class="btn {{ $viewMode === 'matrix' ? 'btn-primary' : 'btn-outline-primary' }}">
                    <i class="bi bi-grid-3x3-gap me-1"></i> Matriks Blok
                </a>
            </div>
            <a href="{{ route('admin.lesson-periods.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i> Atur Jam &amp; Istirahat
            </a>
            <a href="{{ route('admin.schedules.matrix-pdf') }}" target="_blank" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF Blok
            </a>
            <a href="{{ route('admin.schedules.template') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template
            </a>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importScheduleModal">
                <i class="bi bi-upload me-1"></i> Import
            </button>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createScheduleModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal
            </button>
        </div>
    </div>
@stop

@section('css')
<style>
    .matrix-scroll-wrap {
        max-height: 74vh;
        overflow: auto;
    }
    .matrix-table thead th {
        position: sticky;
        top: 0;
        z-index: 3;
        background-color: var(--bs-tertiary-bg);
        white-space: nowrap;
        font-size: 0.78rem;
        letter-spacing: 0.02em;
        border-bottom-width: 2px;
    }
    .matrix-table tbody.matrix-day-group + tbody.matrix-day-group {
        border-top: 2px solid var(--bs-border-color);
    }
    .matrix-day-cell {
        background-color: var(--bs-tertiary-bg) !important;
        font-weight: 700;
        font-size: 0.78rem;
        letter-spacing: 0.04em;
        vertical-align: middle;
        text-transform: uppercase;
    }
    .matrix-class-col {
        min-width: 84px;
    }
    .matrix-cell-btn {
        border-radius: 0.375rem;
        font-size: 0.76rem;
        line-height: 1.35;
        padding: 0.24rem 0.3rem;
        transition: transform 0.12s ease, opacity 0.15s ease, box-shadow 0.15s ease;
    }
    .matrix-cell-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.18);
    }
    .matrix-empty-cell {
        padding: 0.15rem !important;
    }
    .matrix-empty-btn {
        width: 100%;
        padding: 0.14rem 0;
        font-size: 0.75rem;
        border: 1px dashed transparent;
        background: transparent;
        color: var(--bs-secondary-color);
        opacity: 0.28;
        border-radius: 0.375rem;
        transition: opacity 0.15s ease, border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
    }
    .matrix-empty-cell:hover .matrix-empty-btn,
    .matrix-empty-btn:focus {
        opacity: 1;
        border-color: var(--bs-primary);
        background-color: var(--bs-primary-bg-subtle);
        color: var(--bs-primary);
    }
    .matrix-break-row td {
        background-color: var(--bs-secondary-bg) !important;
        color: var(--bs-secondary-color);
        font-size: 0.74rem;
        padding-top: 0.28rem !important;
        padding-bottom: 0.28rem !important;
    }
    #scheduleMatrixTable.is-filtering .matrix-cell-btn:not(.is-highlighted) {
        opacity: 0.16;
        filter: grayscale(45%);
    }
    #scheduleMatrixTable.is-filtering .matrix-cell-btn.is-highlighted {
        box-shadow: 0 0 0 2px var(--bs-body-color), 0 3px 10px rgba(0, 0, 0, 0.24);
        transform: scale(1.03);
    }
    .teacher-load-row {
        cursor: pointer;
        transition: background-color 0.12s ease;
    }
    .teacher-load-row.is-active td {
        background-color: var(--bs-primary-bg-subtle) !important;
    }
</style>
@stop

@section('content')
    @include('partials.alerts')

    @if ($viewMode === 'matrix' && $matrix)
        <div class="card card-outline card-primary shadow-sm mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h3 class="card-title mb-0"><i class="bi bi-grid-3x3-gap me-1"></i> Matriks Jadwal Sistem Blok</h3>
                    <span class="badge text-bg-light border d-none" id="activeTeacherBadge">
                        Menyorot: <strong id="activeTeacherName"></strong>
                        <button type="button" class="btn-close ms-1" style="font-size: 0.55rem;" id="clearTeacherHighlightBtn" aria-label="Reset sorotan"></button>
                    </span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <span class="small text-muted">Format: <strong>MAPEL-GURU</strong> (contoh: <code>IPA-11</code>)</span>
                </div>
            </div>

            <div class="px-3 py-2 border-bottom bg-body-tertiary d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Filter Hari Matriks">
                    <button type="button" class="btn btn-primary" data-matrix-day-filter="all">Semua Hari</button>
                    @foreach ($matrix['days'] as $dayNum => $dayInfo)
                        <button type="button" class="btn btn-outline-secondary" data-matrix-day-filter="{{ $dayNum }}">{{ $dayInfo['day_name'] }}</button>
                    @endforeach
                </div>
                <div class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i> Klik sel berwarna untuk <strong>edit</strong>, klik <strong>+</strong> untuk <strong>tambah cepat</strong>, atau klik nama guru di bawah untuk <strong>sorot jadwal</strong>.
                </div>
            </div>

            <div class="card-body p-0">
                @if ($matrix['classrooms']->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-grid-3x3-gap fs-2 d-block mb-2 opacity-50"></i>
                        Belum ada data kelas pada tahun ajaran aktif. Tambahkan kelas terlebih dahulu di menu <strong>Master Kelas</strong>.
                    </div>
                @else
                    <div class="matrix-scroll-wrap">
                        <table class="table table-bordered table-sm align-middle text-center mb-0 matrix-table" id="scheduleMatrixTable">
                            <thead>
                                <tr>
                                    <th style="width: 78px;">HARI</th>
                                    <th style="width: 44px;">JAM</th>
                                    <th style="width: 112px;">WAKTU</th>
                                    @foreach ($matrix['classrooms'] as $classroom)
                                        <th class="matrix-class-col">{{ $classroom->name }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            @foreach ($matrix['days'] as $dayNum => $dayInfo)
                                <tbody class="matrix-day-group" data-matrix-day-group="{{ $dayNum }}">
                                    @foreach ($dayInfo['periods'] as $idx => $pNum)
                                        <tr>
                                            @if ($idx === 0)
                                                <td rowspan="{{ $dayInfo['row_count'] }}" class="matrix-day-cell">
                                                    {{ $dayInfo['day_name'] }}
                                                </td>
                                            @endif
                                            <td class="fw-semibold small text-body-secondary">{{ $pNum }}</td>
                                            <td class="small text-muted text-nowrap">{{ $dayInfo['time_ranges'][$pNum] ?? '-' }}</td>
                                            @foreach ($matrix['classrooms'] as $classroom)
                                                @php
                                                    $sched = $matrix['cells'][$dayNum][$pNum][$classroom->id] ?? null;
                                                    $pal = $sched?->teacher?->matrixColorPalette();
                                                @endphp
                                                @if ($sched && $pal)
                                                    <td class="p-1">
                                                        <button type="button"
                                                            class="btn btn-sm w-100 fw-bold border-0 matrix-cell-btn"
                                                            style="background-color: {{ $pal['bg'] }}; color: {{ $pal['text'] }};"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editScheduleModal"
                                                            data-action="{{ route('admin.schedules.update', $sched) }}"
                                                            data-teacher-id="{{ $sched->teacher_id }}"
                                                            data-classroom-id="{{ $sched->classroom_id }}"
                                                            data-subject-id="{{ $sched->subject_id }}"
                                                            data-day="{{ $sched->day_of_week }}"
                                                            data-start="{{ $sched->start_period }}"
                                                            data-end="{{ $sched->end_period }}"
                                                            title="{{ $sched->subject?->name }} — {{ $sched->teacher?->name }} ({{ $sched->period_range }})">
                                                            {{ $sched->matrix_code }}
                                                        </button>
                                                    </td>
                                                @else
                                                    <td class="matrix-empty-cell">
                                                        <button type="button"
                                                            class="matrix-empty-btn"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#createScheduleModal"
                                                            data-day="{{ $dayNum }}"
                                                            data-period="{{ $pNum }}"
                                                            data-classroom-id="{{ $classroom->id }}"
                                                            title="Tambah jadwal {{ $classroom->name }} — {{ $dayInfo['day_name'] }} Jam ke-{{ $pNum }}">
                                                            <i class="bi bi-plus-lg"></i>
                                                        </button>
                                                    </td>
                                                @endif
                                            @endforeach
                                        </tr>

                                        @if (isset($dayInfo['breaks_after'][$pNum]))
                                            @php $brk = $dayInfo['breaks_after'][$pNum]; @endphp
                                            <tr class="matrix-break-row">
                                                <td class="text-muted">—</td>
                                                <td class="text-nowrap fw-semibold">{{ $brk['time_range'] }}</td>
                                                <td colspan="{{ $matrix['classrooms']->count() }}" class="fw-semibold text-uppercase">
                                                    <i class="bi bi-cup-hot me-1"></i>{{ $brk['label'] }}
                                                    <span class="fw-normal text-muted">({{ $brk['minutes'] }} menit)</span>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="row g-3 align-items-start">
            <div class="col-lg-5">
                <div class="card card-outline card-success shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <h3 class="card-title mb-0"><i class="bi bi-person-lines-fill me-1"></i> Beban Jam Mengajar (JP)</h3>
                        <span class="badge text-bg-light border text-muted small ms-auto">Klik nama untuk sorot</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 360px;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="sticky-top bg-body-tertiary">
                                    <tr>
                                        <th class="ps-3">Pengajar</th>
                                        <th class="text-center" style="width: 64px;">KD.</th>
                                        <th class="text-center pe-3" style="width: 64px;">JP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($matrix['teacher_loads'] as $row)
                                        @php $pal = $row['teacher']->matrixColorPalette(); @endphp
                                        <tr class="teacher-load-row"
                                            data-highlight-teacher="{{ $row['teacher']->id }}"
                                            data-teacher-name="{{ $row['teacher']->name }}"
                                            title="Klik untuk menyorot jadwal {{ $row['teacher']->name }} di matriks">
                                            <td class="small ps-3">{{ $row['teacher']->name }}</td>
                                            <td class="text-center">
                                                <span class="badge fw-bold" style="background-color: {{ $pal['bg'] }}; color: {{ $pal['text'] }};">{{ $row['code'] }}</span>
                                            </td>
                                            <td class="text-center fw-bold small pe-3">{{ $row['total_jp'] }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center text-muted py-4 small">Belum ada beban mengajar tercatat.</td></tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="fw-bold bg-body-tertiary">
                                    <tr>
                                        <td colspan="2" class="ps-3">JUMLAH TOTAL JP</td>
                                        <td class="text-center pe-3"><span class="badge text-bg-primary">{{ $matrix['grand_total_jp'] }}</span></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-outline card-secondary shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <h3 class="card-title mb-0"><i class="bi bi-book me-1"></i> Kode Mata Pelajaran</h3>
                        <a href="{{ route('admin.subjects.index') }}" class="btn btn-xs btn-outline-secondary ms-auto">Kelola</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 360px;">
                            <table class="table table-sm align-middle mb-0 small">
                                <thead class="sticky-top bg-body-tertiary">
                                    <tr>
                                        <th class="ps-3" style="width: 82px;">Kode</th>
                                        <th>Mata Pelajaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($matrix['subjects'] as $subject)
                                        <tr>
                                            <td class="ps-3"><span class="badge text-bg-light border font-monospace">{{ $subject->code }}</span></td>
                                            <td>{{ $subject->name }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2" class="text-center text-muted py-4">Belum ada data mata pelajaran.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="card card-outline card-info shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <h3 class="card-title mb-0"><i class="bi bi-shield-check me-1"></i> Jadwal Piket</h3>
                        <a href="{{ route('admin.duty-schedules.index') }}" class="btn btn-xs btn-outline-info ms-auto">Kelola</a>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0 small">
                            <tbody>
                                @forelse ($matrix['duty_by_day'] as $dayNum => $duties)
                                    <tr>
                                        <th class="ps-3 text-nowrap" style="width: 72px;">{{ \App\Models\TeachingSchedule::DAY_NAMES[$dayNum] ?? '-' }}</th>
                                        <td class="pe-3">{{ $duties->pluck('teacher.name')->filter()->implode(', ') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-muted py-4">Belum ada jadwal piket.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card card-outline card-primary shadow-sm">
            <div class="card-header">
                <form method="GET" class="row g-2 align-items-center">
                    <input type="hidden" name="view" value="list">
                    <div class="col-md-2">
                        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari guru / mapel / kelas..." value="{{ $search }}">
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="day_of_week" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Hari</option>
                            @foreach ($days as $dayNum => $dayName)
                                <option value="{{ $dayNum }}" @selected($dayFilter === $dayNum)>{{ $dayName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="classroom_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" @selected($classroomFilter === $classroom->id)>{{ $classroom->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Mapel</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected($subjectFilter === $subject->id)>{{ $subject->code }} — {{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="teacher_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Guru</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected($teacherFilter === $teacher->id)>
                                    {{ $teacher->teacher_code ? "[{$teacher->teacher_code}] " : '' }}{{ $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-1">
                        <select name="per_page" class="form-select form-select-sm" title="Jumlah baris per halaman" onchange="this.form.submit()">
                            @foreach ($perPageOptions as $opt)
                                <option value="{{ $opt }}" @selected((string) $opt === $perPageOption)>
                                    {{ $opt === 'all' ? 'Semua' : $opt }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-1 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary flex-fill" title="Terapkan Filter"><i class="bi bi-search"></i></button>
                        <a href="{{ route('admin.schedules.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>
            <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="schedules">
                <div class="d-flex align-items-center gap-2 small fw-semibold">
                    <i class="bi bi-check2-square"></i>
                    <span><strong data-bulk-count="schedules">0</strong> jadwal dipilih</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="schedules"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
                </div>
                <form action="{{ route('admin.schedules.bulk-action') }}" method="POST" data-bulk-form="schedules" class="d-flex flex-wrap align-items-center gap-2">
                    @csrf
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="schedules" data-bulk-action="delete" data-bulk-confirm="Hapus :count jadwal mengajar terpilih?">
                        <i class="bi bi-trash me-1"></i> Hapus Jadwal Terpilih
                    </button>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 38px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" data-bulk-all="schedules" title="Pilih semua di halaman ini">
                                </th>
                                <th style="width: 48px;" class="text-center">No</th>
                                <th>Hari</th>
                                <th>Jam Pelajaran</th>
                                <th class="text-center">JP</th>
                                <th>Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Guru Pengampu</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($schedules as $schedule)
                                @php
                                    $startObj = $periodMap->get($schedule->start_period);
                                    $endObj = $periodMap->get($schedule->end_period);
                                    $timeLabel = ($startObj && $endObj)
                                        ? substr($startObj->effectiveStartTime($schedule->day_of_week), 0, 5).' - '.substr($endObj->effectiveEndTime($schedule->day_of_week), 0, 5).' '.config('app.timezone_label', 'WIB')
                                        : null;
                                    $pal = $schedule->teacher?->matrixColorPalette();
                                @endphp
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input" data-bulk-item="schedules" value="{{ $schedule->id }}">
                                    </td>
                                    <td class="text-center text-muted small">{{ ($schedules->firstItem() ?? 1) + $loop->index }}</td>
                                    <td><span class="badge text-bg-primary">{{ $schedule->day_name }}</span></td>
                                    <td>
                                        <div class="fw-semibold">{{ $schedule->period_range }}</div>
                                        @if ($timeLabel)
                                            <small class="text-muted">{{ $timeLabel }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center"><span class="badge badge-neutral">{{ $schedule->periods_count }} JP</span></td>
                                    <td><span class="badge badge-rombel">{{ $schedule->classroom?->name }}</span></td>
                                    <td>
                                        <span class="badge fw-bold me-1" @if($pal) style="background-color: {{ $pal['bg'] }}; color: {{ $pal['text'] }};" @endif>{{ $schedule->matrix_code }}</span>
                                        <span>{{ $schedule->subject?->name }}</span>
                                    </td>
                                    <td class="fw-semibold">{{ $schedule->teacher?->name }}</td>
                                    <td class="text-end text-nowrap">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-warning btn-edit-schedule"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editScheduleModal"
                                            data-action="{{ route('admin.schedules.update', $schedule) }}"
                                            data-teacher-id="{{ $schedule->teacher_id }}"
                                            data-classroom-id="{{ $schedule->classroom_id }}"
                                            data-subject-id="{{ $schedule->subject_id }}"
                                            data-day="{{ $schedule->day_of_week }}"
                                            data-start="{{ $schedule->start_period }}"
                                            data-end="{{ $schedule->end_period }}"
                                            title="Edit Jadwal">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.schedules.destroy', $schedule) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus jadwal mengajar ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Jadwal"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted py-4">Belum ada jadwal mengajar sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    @if ($schedules->total() > 0)
                        Menampilkan <strong>{{ $schedules->firstItem() }}</strong>–<strong>{{ $schedules->lastItem() }}</strong> dari <strong>{{ $schedules->total() }}</strong> jadwal
                    @else
                        Menampilkan 0 jadwal
                    @endif
                </div>
                @if ($schedules->hasPages())
                    <div>{{ $schedules->links() }}</div>
                @endif
            </div>
        </div>
    @endif

    {{-- Reusable Edit Modal (outside table/card for valid HTML5 & clean Bootstrap 5 rendering) --}}
    <div class="modal fade" id="editScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editScheduleForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Jadwal Mengajar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Guru Pengampu <span class="text-danger">*</span></label>
                        <select name="teacher_id" id="editScheduleTeacher" class="form-select" required>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">
                                    {{ $teacher->teacher_code ? "[{$teacher->teacher_code}] " : '' }}{{ $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kelas <span class="text-danger">*</span></label>
                            <select name="classroom_id" id="editScheduleClassroom" class="form-select" required>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select name="subject_id" id="editScheduleSubject" class="form-select" required>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->code }} — {{ $subject->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Hari <span class="text-danger">*</span></label>
                            <select name="day_of_week" id="editScheduleDay" class="form-select" required>
                                @foreach ($days as $dayNum => $dayName)
                                    <option value="{{ $dayNum }}">{{ $dayName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="number" name="start_period" id="editScheduleStart" min="1" max="20" class="form-control" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="number" name="end_period" id="editScheduleEnd" min="1" max="20" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="createScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.schedules.store') }}" method="POST" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-calendar-plus me-2 text-primary"></i>Tambah Jadwal Mengajar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Guru Pengampu <span class="text-danger">*</span></label>
                        <select name="teacher_id" id="createScheduleTeacher" class="form-select" required>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">
                                    {{ $teacher->teacher_code ? "[{$teacher->teacher_code}] " : '' }}{{ $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kelas <span class="text-danger">*</span></label>
                            <select name="classroom_id" id="createScheduleClassroom" class="form-select" required>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select name="subject_id" id="createScheduleSubject" class="form-select" required>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->code }} — {{ $subject->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Hari <span class="text-danger">*</span></label>
                            <select name="day_of_week" id="createScheduleDay" class="form-select" required>
                                @foreach ($days as $dayNum => $dayName)
                                    <option value="{{ $dayNum }}">{{ $dayName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="number" name="start_period" id="createScheduleStart" min="1" max="20" class="form-control" value="1" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="number" name="end_period" id="createScheduleEnd" min="1" max="20" class="form-control" value="2" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="importScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.schedules.import') }}" method="POST" enctype="multipart/form-data" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Jadwal dari Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Kolom yang didukung: <code>kode_guru</code> atau <code>email_guru</code>, <code>kode_mapel</code>, <code>kelas</code>, <code>hari</code> (Senin–Sabtu / 1–6), <code>jam_mulai</code>, <code>jam_selesai</code>.</p>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-upload me-1"></i> Mulai Import</button>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModal = document.getElementById('editScheduleModal');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            document.getElementById('editScheduleForm').action = btn.dataset.action;
            document.getElementById('editScheduleTeacher').value = btn.dataset.teacherId;
            document.getElementById('editScheduleClassroom').value = btn.dataset.classroomId;
            document.getElementById('editScheduleSubject').value = btn.dataset.subjectId;
            document.getElementById('editScheduleDay').value = btn.dataset.day;
            document.getElementById('editScheduleStart').value = btn.dataset.start;
            document.getElementById('editScheduleEnd').value = btn.dataset.end;
        });
    }

    const createModal = document.getElementById('createScheduleModal');
    const createStart = document.getElementById('createScheduleStart');
    const createEnd = document.getElementById('createScheduleEnd');
    if (createModal) {
        createModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            const classroomSelect = document.getElementById('createScheduleClassroom');
            const daySelect = document.getElementById('createScheduleDay');

            if (btn.dataset.classroomId && classroomSelect) {
                classroomSelect.value = btn.dataset.classroomId;
            }
            if (btn.dataset.day && daySelect) {
                daySelect.value = btn.dataset.day;
            }
            if (btn.dataset.period && createStart && createEnd) {
                const p = parseInt(btn.dataset.period, 10) || 1;
                createStart.value = p;
                createEnd.value = p;
            } else if (createStart && createEnd) {
                createStart.value = 1;
                createEnd.value = 2;
            }
        });
    }

    if (createStart && createEnd) {
        createStart.addEventListener('change', function () {
            if (parseInt(createEnd.value, 10) < parseInt(createStart.value, 10)) {
                createEnd.value = createStart.value;
            }
        });
    }

    // Matrix Day Filter Pills
    const dayFilterBtns = document.querySelectorAll('[data-matrix-day-filter]');
    const dayGroups = document.querySelectorAll('[data-matrix-day-group]');
    dayFilterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetDay = btn.dataset.matrixDayFilter;
            dayFilterBtns.forEach(function (b) {
                b.classList.toggle('btn-primary', b === btn);
                b.classList.toggle('btn-outline-secondary', b !== btn);
            });
            dayGroups.forEach(function (tbody) {
                const show = targetDay === 'all' || tbody.dataset.matrixDayGroup === targetDay;
                tbody.classList.toggle('d-none', !show);
            });
        });
    });

    // Matrix Teacher Click-to-Highlight
    const matrixTable = document.getElementById('scheduleMatrixTable');
    const teacherRows = document.querySelectorAll('[data-highlight-teacher]');
    const activeBadge = document.getElementById('activeTeacherBadge');
    const activeTeacherName = document.getElementById('activeTeacherName');
    const clearHighlightBtn = document.getElementById('clearTeacherHighlightBtn');
    let selectedTeacherId = null;

    function applyTeacherHighlight(teacherId, teacherName) {
        if (!matrixTable) return;

        selectedTeacherId = teacherId;
        const cells = matrixTable.querySelectorAll('.matrix-cell-btn');

        if (!teacherId) {
            matrixTable.classList.remove('is-filtering');
            cells.forEach(function (c) { c.classList.remove('is-highlighted'); });
            teacherRows.forEach(function (r) { r.classList.remove('is-active'); });
            if (activeBadge) activeBadge.classList.add('d-none');
            return;
        }

        matrixTable.classList.add('is-filtering');
        cells.forEach(function (c) {
            c.classList.toggle('is-highlighted', c.dataset.teacherId === teacherId);
        });
        teacherRows.forEach(function (r) {
            r.classList.toggle('is-active', r.dataset.highlightTeacher === teacherId);
        });
        if (activeTeacherName) activeTeacherName.textContent = teacherName || '';
        if (activeBadge) activeBadge.classList.remove('d-none');
    }

    teacherRows.forEach(function (row) {
        row.addEventListener('click', function () {
            const tid = row.dataset.highlightTeacher;
            if (selectedTeacherId === tid) {
                applyTeacherHighlight(null, null);
            } else {
                applyTeacherHighlight(tid, row.dataset.teacherName);
                if (matrixTable) {
                    matrixTable.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
        });
    });

    if (clearHighlightBtn) {
        clearHighlightBtn.addEventListener('click', function () {
            applyTeacherHighlight(null, null);
        });
    }
});
</script>
@stop
