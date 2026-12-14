@extends('adminlte::page')

@section('title', 'Jadwal Piket Harian')

@section('content_header')
    <div>
        <h1 class="h4 mb-0 fw-semibold">Master Jadwal Piket Harian</h1>
        <small class="text-muted">Tahun Ajaran Aktif: <strong>{{ $activeYear?->display_label ?? 'Belum Aktif' }}</strong> — Tampil otomatis di Dasbor Kepala Sekolah & Dasbor Guru.</small>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @php
        $totalDutyRows = $dutySchedules->flatten()->count();
    @endphp

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <div class="card card-outline card-primary shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header"><h3 class="card-title">Tambah Petugas Piket</h3></div>
                <form action="{{ route('admin.duty-schedules.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Hari Piket <span class="text-danger">*</span></label>
                            <select name="day_of_week" class="form-select" required>
                                @foreach ($days as $dayNum => $dayName)
                                    <option value="{{ $dayNum }}" @selected((int) old('day_of_week') === $dayNum)>{{ $dayName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Pilih Guru / Petugas Piket <span class="text-danger">*</span></label>
                                <div class="d-flex gap-2 small">
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="dutyTeacherSelectAll">Pilih Semua</button>
                                    <span class="text-muted">|</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-secondary" id="dutyTeacherClearAll">Batal Pilih</button>
                                </div>
                            </div>
                            <input type="text" id="dutyTeacherSearch" class="form-control form-control-sm mb-2" placeholder="Cari nama atau kode guru...">
                            <div class="border rounded p-2" style="max-height: 220px; overflow-y: auto;" id="dutyTeacherList">
                                @forelse ($teachers as $teacher)
                                    <label class="form-check d-flex align-items-center gap-2 py-1 px-1 mb-0 rounded duty-teacher-item" style="cursor: pointer;">
                                        <input
                                            type="checkbox"
                                            name="teacher_ids[]"
                                            value="{{ $teacher->id }}"
                                            class="form-check-input ms-0 mt-0 duty-teacher-checkbox"
                                            @checked(in_array($teacher->id, array_map('intval', (array) old('teacher_ids', [])), true))
                                        >
                                        <span class="small">
                                            @if ($teacher->teacher_code)
                                                <span class="badge badge-neutral me-1">{{ $teacher->teacher_code }}</span>
                                            @endif
                                            {{ $teacher->name }}
                                        </span>
                                    </label>
                                @empty
                                    <div class="text-muted small text-center py-2">Belum ada data guru aktif.</div>
                                @endforelse
                            </div>
                            <small class="text-muted">Bisa centang beberapa guru sekaligus untuk hari yang sama.</small>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Keterangan (Opsional)</label>
                            <input type="text" name="notes" class="form-control" placeholder="Contoh: Koordinator Piket" value="{{ old('notes') }}">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Tambah ke Jadwal Piket</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-outline card-info shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title mb-0">Daftar Petugas Piket Mingguan</h3>
                    <span class="badge text-bg-info ms-auto">Total: {{ $totalDutyRows }} Penugasan</span>
                </div>
                <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="duty-schedules">
                    <div class="d-flex align-items-center gap-2 small fw-semibold">
                        <i class="bi bi-check2-square"></i>
                        <span><strong data-bulk-count="duty-schedules">0</strong> petugas piket dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="duty-schedules">
                            <i class="bi bi-x-lg me-1"></i> Batal Pilih
                        </button>
                    </div>
                    <form action="{{ route('admin.duty-schedules.bulk-action') }}" method="POST" data-bulk-form="duty-schedules" class="d-flex align-items-center gap-2">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="duty-schedules" data-bulk-action="delete" data-bulk-confirm="Hapus :count jadwal petugas piket terpilih?">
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
                                        <input type="checkbox" class="form-check-input" id="selectAllDuty" data-bulk-all="duty-schedules" title="Pilih semua petugas piket">
                                    </th>
                                    <th style="width: 110px;">Hari</th>
                                    <th>Petugas Piket</th>
                                    <th>Keterangan</th>
                                    <th class="text-end" style="width: 72px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($days as $dayNum => $dayName)
                                    @php $dayList = $dutySchedules->get($dayNum, collect()); @endphp
                                    @forelse ($dayList as $duty)
                                        <tr>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" data-bulk-item="duty-schedules" value="{{ $duty->id }}">
                                            </td>
                                            <td>
                                                <span class="badge text-bg-primary">{{ $dayName }}</span>
                                            </td>
                                            <td class="fw-semibold">
                                                @if ($duty->teacher?->teacher_code)
                                                    <span class="badge badge-neutral me-1">{{ $duty->teacher->teacher_code }}</span>
                                                @endif
                                                {{ $duty->teacher?->name ?? '-' }}
                                            </td>
                                            <td class="small text-muted">{{ $duty->notes ?: '-' }}</td>
                                            <td class="text-end text-nowrap">
                                                <form action="{{ route('admin.duty-schedules.destroy', $duty) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus petugas piket ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-center text-muted">—</td>
                                            <td><span class="badge badge-neutral">{{ $dayName }}</span></td>
                                            <td colspan="3" class="text-muted small">Belum ada petugas piket</td>
                                        </tr>
                                    @endforelse
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('dutyTeacherSearch');
    const items = Array.from(document.querySelectorAll('.duty-teacher-item'));
    const selectAllBtn = document.getElementById('dutyTeacherSelectAll');
    const clearAllBtn = document.getElementById('dutyTeacherClearAll');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim().toLowerCase();
            items.forEach(function (item) {
                const match = item.textContent.toLowerCase().includes(q);
                item.classList.toggle('d-none', !match);
                item.classList.toggle('d-flex', match);
            });
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            items.forEach(function (item) {
                if (!item.classList.contains('d-none')) {
                    const cb = item.querySelector('.duty-teacher-checkbox');
                    if (cb) cb.checked = true;
                }
            });
        });
    }

    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function () {
            items.forEach(function (item) {
                const cb = item.querySelector('.duty-teacher-checkbox');
                if (cb) cb.checked = false;
            });
        });
    }
});
</script>
@stop
