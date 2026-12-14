@extends('adminlte::page')

@section('title', 'Hari Libur Nasional & Sekolah')

@section('content_header')
    <div>
        <h1 class="h4 mb-0 fw-semibold">Master Hari Libur</h1>
        <small class="text-muted">Pengecualian otomatis untuk jadwal pengingat WhatsApp &amp; perhitungan beban kepatuhan guru.</small>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <div class="card card-outline card-primary shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header"><h3 class="card-title">Tambah Hari Libur</h3></div>
                <form action="{{ route('admin.holidays.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
                            <select name="academic_year_id" class="form-select" required>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}" @selected($year->id === $activeYear?->id)>{{ $year->display_label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="{{ old('date') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Keterangan Libur <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Hari Kemerdekaan RI" value="{{ old('name') }}" required>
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
                <div class="card-header"><h3 class="card-title">Daftar Hari Libur Terdaftar</h3></div>
                <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="holidays">
                    <div class="d-flex align-items-center gap-2 small fw-semibold">
                        <i class="bi bi-check2-square"></i>
                        <span><strong data-bulk-count="holidays">0</strong> hari libur dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="holidays"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
                    </div>
                    <form action="{{ route('admin.holidays.bulk-action') }}" method="POST" data-bulk-form="holidays" class="d-flex align-items-center gap-2">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="holidays" data-bulk-action="delete" data-bulk-confirm="Hapus :count hari libur terpilih?">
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
                                        <input type="checkbox" class="form-check-input" data-bulk-all="holidays" title="Pilih semua di halaman ini">
                                    </th>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th>Tahun Ajaran</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($holidays as $holiday)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input" data-bulk-item="holidays" value="{{ $holiday->id }}">
                                        </td>
                                        <td class="fw-semibold text-nowrap">{{ $holiday->date->translatedFormat('d F Y') }}</td>
                                        <td>{{ $holiday->name }}</td>
                                        <td>{{ $holiday->academicYear?->display_label }}</td>
                                        <td class="text-end">
                                            <form action="{{ route('admin.holidays.destroy', $holiday) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus hari libur ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada hari libur terdaftar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($holidays->hasPages())
                    <div class="card-footer">{{ $holidays->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@stop
