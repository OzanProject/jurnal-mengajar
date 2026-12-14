@extends('adminlte::page')

@section('title', 'Data Siswa')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h4 mb-0 fw-semibold">Master Data Siswa</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.students.template') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importStudentModal">
                <i class="bi bi-upload me-1"></i> Import Excel
            </button>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createStudentModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Siswa
            </button>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari NISN atau nama siswa..." value="{{ $search }}">
                </div>
                <div class="col-6 col-md-2">
                    <select name="classroom_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($classroomId === $classroom->id)>{{ $classroom->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="gender" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua L/P</option>
                        <option value="L" @selected($genderFilter === 'L')>Laki-laki (L)</option>
                        <option value="P" @selected($genderFilter === 'P')>Perempuan (P)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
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
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('admin.students.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="students">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="students">0</strong> siswa dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="students"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
            </div>
            <form action="{{ route('admin.students.bulk-action') }}" method="POST" data-bulk-form="students" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <div class="input-group input-group-sm" style="width: auto;">
                    <select name="target_classroom_id" class="form-select form-select-sm" style="max-width: 150px;" title="Kelas tujuan pindah">
                        <option value="">Pindah ke kelas...</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary" data-bulk-trigger="students" data-bulk-action="move_classroom" data-bulk-confirm="Pindahkan :count siswa terpilih ke kelas tujuan?">
                        <i class="bi bi-arrow-left-right me-1"></i> Pindah
                    </button>
                </div>
                <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="students" data-bulk-action="activate" data-bulk-confirm="Aktifkan :count siswa terpilih?">
                    <i class="bi bi-check-circle me-1"></i> Aktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-secondary" data-bulk-trigger="students" data-bulk-action="deactivate" data-bulk-confirm="Nonaktifkan :count siswa terpilih?">
                    <i class="bi bi-slash-circle me-1"></i> Nonaktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="students" data-bulk-action="delete" data-bulk-confirm="Hapus permanen :count data siswa terpilih?">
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
                                <input type="checkbox" class="form-check-input" data-bulk-all="students" title="Pilih semua di halaman ini">
                            </th>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th class="text-center">L/P</th>
                            <th>Kelas</th>
                            <th>WA Orang Tua</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" data-bulk-item="students" value="{{ $student->id }}">
                                </td>
                                <td class="text-center text-muted small">{{ ($students->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="font-monospace small">{{ $student->nisn }}</td>
                                <td class="fw-semibold">{{ $student->name }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $student->gender === 'L' ? 'text-bg-primary' : 'text-bg-danger' }}">{{ $student->gender }}</span>
                                </td>
                                <td><span class="badge badge-rombel">{{ $student->classroom?->name }}</span></td>
                                <td class="small font-monospace">{{ $student->parent_phone ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $student->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editStudentModal"
                                        data-action="{{ route('admin.students.update', $student) }}"
                                        data-nisn="{{ $student->nisn }}"
                                        data-classroom-id="{{ $student->classroom_id }}"
                                        data-name="{{ $student->name }}"
                                        data-gender="{{ $student->gender }}"
                                        data-parent-phone="{{ $student->parent_phone }}"
                                        data-active="{{ $student->is_active ? '1' : '0' }}"
                                        title="Edit Siswa">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('admin.students.destroy', $student) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data siswa ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Siswa"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data siswa sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                @if ($students->total() > 0)
                    Menampilkan <strong>{{ $students->firstItem() }}</strong>–<strong>{{ $students->lastItem() }}</strong> dari <strong>{{ $students->total() }}</strong> siswa
                @else
                    Menampilkan 0 siswa
                @endif
            </div>
            @if ($students->hasPages())
                <div>{{ $students->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Reusable Edit Student Modal --}}
    <div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editStudentForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Data Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NISN <span class="text-danger">*</span></label>
                            <input type="text" name="nisn" id="editStudentNisn" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kelas <span class="text-danger">*</span></label>
                            <select name="classroom_id" id="editStudentClassroom" class="form-select" required>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editStudentName" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Jenis Kelamin</label>
                            <select name="gender" id="editStudentGender" class="form-select" required>
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">No. WA Orang Tua / Wali</label>
                            <input type="text" name="parent_phone" id="editStudentParentPhone" class="form-control" placeholder="0813xxxx">
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editStudentActive">
                        <label class="form-check-label" for="editStudentActive">Siswa Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="createStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.students.store') }}" method="POST" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Siswa Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NISN <span class="text-danger">*</span></label>
                            <input type="text" name="nisn" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kelas <span class="text-danger">*</span></label>
                            <select name="classroom_id" class="form-select" required>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}" @selected($classroomId === $classroom->id)>{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Jenis Kelamin</label>
                            <select name="gender" class="form-select" required>
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">No. WA Orang Tua / Wali (Opsional)</label>
                            <input type="text" name="parent_phone" class="form-control" placeholder="0813xxxx">
                        </div>
                    </div>
                    <input type="hidden" name="is_active" value="1">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="importStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.students.import') }}" method="POST" enctype="multipart/form-data" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Data Siswa dari Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2">Kolom yang didukung: <code>nisn</code>, <code>nama</code>, <code>jk</code> (L/P), <code>kelas</code>, <code>tingkat</code> (opsional), <code>no_wa_ortu</code>.</p>
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="bi bi-info-circle me-1"></i>Jika nama kelas pada kolom <code>kelas</code> belum ada di <strong>Data Kelas</strong> (Tahun Ajaran aktif), sistem akan <strong>otomatis membuat kelas baru</strong> tersebut.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kelas Bawaan (opsional jika kolom kelas kosong)</label>
                        <select name="default_classroom_id" class="form-select">
                            <option value="">— Baca dari kolom kelas di Excel —</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                            @endforeach
                        </select>
                    </div>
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
    const editModal = document.getElementById('editStudentModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editStudentForm').action = btn.dataset.action;
        document.getElementById('editStudentNisn').value = btn.dataset.nisn || '';
        document.getElementById('editStudentClassroom').value = btn.dataset.classroomId || '';
        document.getElementById('editStudentName').value = btn.dataset.name || '';
        document.getElementById('editStudentGender').value = btn.dataset.gender || 'L';
        document.getElementById('editStudentParentPhone').value = btn.dataset.parentPhone || '';
        document.getElementById('editStudentActive').checked = btn.dataset.active === '1';
    });
});
</script>
@stop
