@extends('adminlte::page')

@section('title', 'Tahun Ajaran & Semester')

@section('content_header')
    <div>
        <h1 class="h4 mb-0 fw-semibold">Master Tahun Ajaran &amp; Semester</h1>
        <small class="text-muted">Atur tahun pelajaran dan semester aktif yang digunakan seluruh jadwal, jurnal KBM, dan ekstrakurikuler.</small>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <div class="card card-outline card-primary shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header">
                    <h3 class="card-title">Tambah Tahun Ajaran</h3>
                </div>
                <form action="{{ route('admin.academic-years.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: 2026/2027" value="{{ old('name') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
                            <select name="semester" class="form-select" required>
                                @foreach ($semesters as $sem)
                                    <option value="{{ $sem->value }}" @selected(old('semester') === $sem->value)>{{ $sem->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1">
                            <label class="form-check-label" for="is_active">Langsung jadikan Tahun Ajaran Aktif</label>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Tambah</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-outline card-secondary shadow-sm">
                <div class="card-header">
                    <h3 class="card-title">Daftar Tahun Ajaran</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 48px;" class="text-center">No</th>
                                    <th>Tahun Ajaran</th>
                                    <th>Semester</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($academicYears as $year)
                                    <tr>
                                        <td class="text-center text-muted small">{{ ($academicYears->firstItem() ?? 1) + $loop->index }}</td>
                                        <td class="fw-semibold">{{ $year->name }}</td>
                                        <td>{{ $year->semester->label() }}</td>
                                        <td>
                                            @if ($year->is_active)
                                                <span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i> Aktif</span>
                                            @else
                                                <span class="badge text-bg-secondary">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @if (! $year->is_active)
                                                <form action="{{ route('admin.academic-years.activate', $year) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-check2-circle me-1"></i> Aktifkan
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.academic-years.destroy', $year) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus tahun ajaran ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            @else
                                                <span class="text-muted small">Periode Berjalan</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada data tahun ajaran.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($academicYears->hasPages())
                    <div class="card-footer">{{ $academicYears->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@stop
