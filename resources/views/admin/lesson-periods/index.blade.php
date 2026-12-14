@extends('adminlte::page')

@section('title', 'Master Jam Pelajaran')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Master Jam Pelajaran &amp; Jeda Istirahat</h1>
            <small class="text-muted">Gunakan <strong>Generator Otomatis</strong> untuk menyusun Jam ke-1 s.d. ke-N + Istirahat + Jadwal Khusus Jumat dalam 1 klik. Jeda waktu otomatis tampil sebagai baris <strong>ISTIRAHAT</strong> di Matriks Jadwal.</small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#generatePeriodsModal">
                <i class="bi bi-magic me-1"></i> Generator Otomatis Jam &amp; Istirahat
            </button>
            <a href="{{ route('admin.schedules.index', ['view' => 'matrix']) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-grid-3x3-gap me-1"></i> Lihat Matriks Jadwal
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <div class="card card-outline card-primary shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header"><h3 class="card-title">Tambah Jam Pelajaran</h3></div>
                <form action="{{ route('admin.lesson-periods.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jam Ke- <span class="text-danger">*</span></label>
                            <input type="number" name="period_number" min="1" max="20" class="form-control" value="{{ old('period_number') }}" required>
                        </div>
                        <div class="mb-2 small fw-semibold text-primary">Waktu Reguler (Senin–Kamis & Sabtu)</div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Mulai <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" class="form-control" value="{{ old('start_time', '07:10') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Selesai <span class="text-danger">*</span></label>
                                <input type="time" name="end_time" class="form-control" value="{{ old('end_time', '07:50') }}" required>
                            </div>
                        </div>
                        <div class="mb-2 small fw-semibold text-success">Waktu Khusus Hari Jumat (Opsional)</div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Mulai Jumat</label>
                                <input type="time" name="friday_start_time" class="form-control" value="{{ old('friday_start_time') }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Selesai Jumat</label>
                                <input type="time" name="friday_end_time" class="form-control" value="{{ old('friday_end_time') }}">
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Label (Opsional)</label>
                            <input type="text" name="label" class="form-control" placeholder="Contoh: Jam ke-1" value="{{ old('label') }}">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-outline card-secondary shadow-sm">
                <div class="card-header"><h3 class="card-title">Daftar Slot Jam Pelajaran</h3></div>
                <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="lesson-periods">
                    <div class="d-flex align-items-center gap-2 small fw-semibold">
                        <i class="bi bi-check2-square"></i>
                        <span><strong data-bulk-count="lesson-periods">0</strong> slot jam dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="lesson-periods">
                            <i class="bi bi-x-lg me-1"></i> Batal Pilih
                        </button>
                    </div>
                    <form action="{{ route('admin.lesson-periods.bulk-action') }}" method="POST" data-bulk-form="lesson-periods" class="d-flex flex-wrap align-items-center gap-2">
                        @csrf
                        <input type="hidden" name="action" value="">
                        <button type="submit" class="btn btn-sm btn-outline-warning" data-bulk-trigger="lesson-periods" data-bulk-action="clear_friday" data-bulk-confirm="Kosongkan waktu khusus Jumat pada :count slot jam terpilih?">
                            <i class="bi bi-clock-history me-1"></i> Reset Jam Jumat
                        </button>
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="lesson-periods" data-bulk-action="delete" data-bulk-confirm="Hapus :count slot jam pelajaran terpilih?">
                            <i class="bi bi-trash me-1"></i> Hapus Terpilih
                        </button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 38px;" class="text-center">
                                        <input type="checkbox" class="form-check-input" data-bulk-all="lesson-periods" title="Pilih semua slot jam">
                                    </th>
                                    <th style="width: 75px;" class="text-center">Jam Ke-</th>
                                    <th>Label</th>
                                    <th>Waktu Reguler</th>
                                    <th>Waktu Khusus Jumat</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($periods as $idx => $period)
                                    @php
                                        $nextPeriod = $periods[$idx + 1] ?? null;
                                        $breakGapMin = 0;
                                        $breakRange = '';
                                        if ($nextPeriod) {
                                            $endCarbon = \Carbon\Carbon::createFromFormat('H:i', substr((string) $period->start_time, 0, 5))->setTimeFromTimeString((string) $period->end_time);
                                            $nextStartCarbon = \Carbon\Carbon::createFromFormat('H:i', substr((string) $nextPeriod->start_time, 0, 5));
                                            $breakGapMin = (int) $endCarbon->diffInMinutes($nextStartCarbon, false);
                                            $breakRange = substr((string) $period->end_time, 0, 5).' - '.substr((string) $nextPeriod->start_time, 0, 5);
                                        }
                                    @endphp
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input" data-bulk-item="lesson-periods" value="{{ $period->id }}">
                                        </td>
                                        <td class="text-center fw-bold">{{ $period->period_number }}</td>
                                        <td>{{ $period->label }}</td>
                                        <td><span class="badge badge-neutral">{{ $period->time_range }} {{ config('app.timezone_label', 'WIB') }}</span></td>
                                        <td>
                                            @if ($period->friday_time_range)
                                                <span class="badge text-bg-success">{{ $period->friday_time_range }} {{ config('app.timezone_label', 'WIB') }}</span>
                                            @else
                                                <span class="text-muted small">Sama dengan reguler</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <button type="button"
                                                class="btn btn-sm btn-outline-warning"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editPeriodModal"
                                                data-action="{{ route('admin.lesson-periods.update', $period) }}"
                                                data-number="{{ $period->period_number }}"
                                                data-start="{{ substr((string) $period->start_time, 0, 5) }}"
                                                data-end="{{ substr((string) $period->end_time, 0, 5) }}"
                                                data-friday-start="{{ $period->friday_start_time ? substr((string) $period->friday_start_time, 0, 5) : '' }}"
                                                data-friday-end="{{ $period->friday_end_time ? substr((string) $period->friday_end_time, 0, 5) : '' }}"
                                                data-label="{{ $period->label }}"
                                                title="Edit Jam Pelajaran">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="{{ route('admin.lesson-periods.destroy', $period) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus slot jam pelajaran ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    @if ($breakGapMin >= 5)
                                        <tr class="table-secondary">
                                            <td colspan="6" class="text-center small fw-semibold py-1">
                                                <i class="bi bi-cup-hot me-1"></i>
                                                {{ $breakGapMin >= 30 ? 'ISTIRAHAT / ISHOMA' : 'ISTIRAHAT' }}
                                                ({{ $breakRange }} {{ config('app.timezone_label', 'WIB') }} • {{ $breakGapMin }} menit)
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada konfigurasi jam pelajaran. Klik <strong>Generator Otomatis</strong> untuk membuat jadwal jam dalam 1 klik.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Reusable Edit Lesson Period Modal --}}
    <div class="modal fade" id="editPeriodModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editPeriodForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-clock me-2 text-warning"></i>Edit Jam Pelajaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-4">
                            <label class="form-label fw-semibold">Jam Ke- <span class="text-danger">*</span></label>
                            <input type="number" name="period_number" id="editPeriodNumber" min="1" max="20" class="form-control" required>
                        </div>
                        <div class="col-8">
                            <label class="form-label fw-semibold">Label</label>
                            <input type="text" name="label" id="editPeriodLabel" class="form-control">
                        </div>
                    </div>
                    <div class="mb-2 small fw-semibold text-primary">Waktu Reguler (Senin–Kamis & Sabtu)</div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small">Mulai <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" id="editPeriodStart" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Selesai <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" id="editPeriodEnd" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-2 small fw-semibold text-success">Waktu Khusus Hari Jumat (Opsional — kosongkan jika sama)</div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small">Mulai Jumat</label>
                            <input type="time" name="friday_start_time" id="editPeriodFridayStart" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Selesai Jumat</label>
                            <input type="time" name="friday_end_time" id="editPeriodFridayEnd" class="form-control">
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

    {{-- Auto-Generate Lesson Periods Modal --}}
    <div class="modal fade" id="generatePeriodsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="{{ route('admin.lesson-periods.generate') }}" method="POST" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-magic me-2 text-success"></i>Generator Otomatis Slot Jam &amp; Istirahat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        Susun seluruh Jam ke-1 s.d. ke-N secara otomatis tanpa hitung menit manual. Jeda istirahat otomatis terdeteksi di Matriks Jadwal Blok &amp; PDF.
                    </div>

                    <div class="fw-semibold small text-primary mb-2">1. Waktu Reguler (Senin–Kamis &amp; Sabtu)</div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Jam Masuk <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" class="form-control form-control-sm" value="07:00" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Durasi / JP (Menit) <span class="text-danger">*</span></label>
                            <input type="number" name="duration_minutes" class="form-control form-control-sm" value="40" min="20" max="90" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Jumlah Jam / Hari <span class="text-danger">*</span></label>
                            <input type="number" name="period_count" class="form-control form-control-sm" value="8" min="1" max="16" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Istirahat 1 setelah Jam ke-</label>
                            <input type="number" name="break1_after" class="form-control form-control-sm" value="3" min="1" max="15" placeholder="Kosong = tanpa">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Durasi Istirahat 1 (mnt)</label>
                            <input type="number" name="break1_minutes" class="form-control form-control-sm" value="20" min="5" max="90">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Istirahat 2 / ISHOMA setelah Jam</label>
                            <input type="number" name="break2_after" class="form-control form-control-sm" value="6" min="1" max="15" placeholder="Opsional">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Durasi ISHOMA (mnt)</label>
                            <input type="number" name="break2_minutes" class="form-control form-control-sm" value="30" min="5" max="90">
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="enableFridayGen" name="enable_friday" value="1" checked>
                        <label class="form-check-label fw-semibold small text-success" for="enableFridayGen">2. Aktifkan Pengaturan Khusus Hari Jumat</label>
                    </div>
                    <div id="fridayGenWrap" class="row g-2 mb-3">
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Jam Masuk Jumat</label>
                            <input type="time" name="friday_start_time" class="form-control form-control-sm" value="07:30">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Durasi / JP Jumat (mnt)</label>
                            <input type="number" name="friday_duration_minutes" class="form-control form-control-sm" value="35" min="20" max="90">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Istirahat Jumat setelah Jam</label>
                            <input type="number" name="friday_break_after" class="form-control form-control-sm" value="3" min="1" max="15">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small">Durasi Istirahat (mnt)</label>
                            <input type="number" name="friday_break_minutes" class="form-control form-control-sm" value="20" min="5" max="90">
                        </div>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="replace_existing" value="1" id="replaceExistingGen" checked>
                        <label class="form-check-label small" for="replaceExistingGen">Hapus slot jam lama yang melebihi jumlah jam baru</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-magic me-1"></i> Generate Sekarang</button>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const friToggle = document.getElementById('enableFridayGen');
    const friWrap = document.getElementById('fridayGenWrap');
    if (friToggle && friWrap) {
        const syncFri = () => {
            friWrap.classList.toggle('d-none', !friToggle.checked);
        };
        friToggle.addEventListener('change', syncFri);
        syncFri();
    }
    const editModal = document.getElementById('editPeriodModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editPeriodForm').action = btn.dataset.action;
        document.getElementById('editPeriodNumber').value = btn.dataset.number || '';
        document.getElementById('editPeriodLabel').value = btn.dataset.label || '';
        document.getElementById('editPeriodStart').value = btn.dataset.start || '';
        document.getElementById('editPeriodEnd').value = btn.dataset.end || '';
        document.getElementById('editPeriodFridayStart').value = btn.dataset.fridayStart || '';
        document.getElementById('editPeriodFridayEnd').value = btn.dataset.fridayEnd || '';
    });
});
</script>
@stop
