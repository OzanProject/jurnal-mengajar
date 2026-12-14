@extends('adminlte::page')

@section('title', 'Master Mata Pelajaran')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Master Mata Pelajaran</h1>
            <small class="text-muted">Kelola daftar kode dan nama mata pelajaran sekolah secara satuan atau massal melalui Excel.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.subjects.template') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importSubjectModal">
                <i class="bi bi-upload me-1"></i> Import Excel
            </button>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <div class="card card-outline card-primary shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header"><h3 class="card-title">Tambah Mata Pelajaran</h3></div>
                <form action="{{ route('admin.subjects.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kode Mapel <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" placeholder="Contoh: MTK" value="{{ old('code') }}" maxlength="20" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Matematika" value="{{ old('name') }}" maxlength="100" required>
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
                <div class="card-header">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari kode atau nama mata pelajaran..." value="{{ $search }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <select name="per_page" class="form-select form-select-sm" title="Jumlah baris per halaman" onchange="this.form.submit()">
                                @foreach ($perPageOptions as $opt)
                                    <option value="{{ $opt }}" @selected((string) $opt === $perPageOption)>
                                        {{ $opt === 'all' ? 'Semua' : $opt.' / hal' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3 d-flex gap-1">
                            <button class="btn btn-sm btn-primary flex-fill" type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                            <a href="{{ route('admin.subjects.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                        </div>
                    </form>
                </div>
                <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="subjects">
                    <div class="d-flex align-items-center gap-2 small fw-semibold">
                        <i class="bi bi-check2-square"></i>
                        <span><strong data-bulk-count="subjects">0</strong> mapel dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="subjects"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
                    </div>
                    <form action="{{ route('admin.subjects.bulk-action') }}" method="POST" data-bulk-form="subjects" class="d-flex align-items-center gap-2">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="subjects" data-bulk-action="delete" data-bulk-confirm="Hapus :count mata pelajaran terpilih?">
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
                                        <input type="checkbox" class="form-check-input" data-bulk-all="subjects" title="Pilih semua di halaman ini">
                                    </th>
                                    <th style="width: 48px;" class="text-center">No</th>
                                    <th style="width: 110px;">Kode</th>
                                    <th>Nama Mata Pelajaran</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subjects as $subject)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input" data-bulk-item="subjects" value="{{ $subject->id }}">
                                        </td>
                                        <td class="text-center text-muted small">{{ ($subjects->firstItem() ?? 1) + $loop->index }}</td>
                                        <td><span class="badge text-bg-primary">{{ $subject->code }}</span></td>
                                        <td class="fw-semibold">{{ $subject->name }}</td>
                                        <td class="text-end text-nowrap">
                                            <button type="button"
                                                class="btn btn-sm btn-outline-warning"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editSubjectModal"
                                                data-action="{{ route('admin.subjects.update', $subject) }}"
                                                data-code="{{ $subject->code }}"
                                                data-name="{{ $subject->name }}"
                                                title="Edit Mata Pelajaran">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="{{ route('admin.subjects.destroy', $subject) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus mata pelajaran ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data mata pelajaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted">
                        @if ($subjects->total() > 0)
                            Menampilkan <strong>{{ $subjects->firstItem() }}–{{ $subjects->lastItem() }}</strong> dari <strong>{{ $subjects->total() }}</strong> mata pelajaran
                        @else
                            Menampilkan 0 mata pelajaran
                        @endif
                    </small>
                    @if ($subjects->hasPages())
                        <div>{{ $subjects->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Reusable Edit Subject Modal --}}
    <div class="modal fade" id="editSubjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editSubjectForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Mata Pelajaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kode Mapel <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="editSubjectCode" class="form-control text-uppercase" maxlength="20" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editSubjectName" class="form-control" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Import Subject Modal --}}
    <div class="modal fade" id="importSubjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.subjects.import') }}" method="POST" enctype="multipart/form-data" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Mata Pelajaran dari Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <div class="fw-semibold mb-1">Format kolom yang didukung:</div>
                        <div>• <code>kode</code> (atau <code>kode_mapel</code> / <code>kd</code>) — contoh: <strong>MTK</strong>, <strong>BIND</strong>, <strong>PAI</strong></div>
                        <div>• <code>nama</code> (atau <code>nama_mapel</code> / <code>mata_pelajaran</code>) — contoh: <strong>Matematika</strong></div>
                        <div class="mt-1">Kode yang sudah terdaftar akan otomatis diperbarui namanya tanpa membuat duplikat.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Excel / CSV <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted">Maksimal 5 MB (format <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code>).</small>
                    </div>

                    <a href="{{ route('admin.subjects.template') }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-download me-1"></i> Unduh Template Excel Mapel
                    </a>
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
    const editModal = document.getElementById('editSubjectModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editSubjectForm').action = btn.dataset.action;
        document.getElementById('editSubjectCode').value = btn.dataset.code || '';
        document.getElementById('editSubjectName').value = btn.dataset.name || '';
    });
});
</script>
@stop
