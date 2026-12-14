@extends('adminlte::page')

@section('title', 'Data Guru')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Master Data Guru</h1>
            <small class="text-muted">
                Kelola tenaga pendidik, <strong>Kode Guru (KD.)</strong>, & pantau beban JP/minggu ({{ $activeYear?->display_label ?? '-' }}: <strong>{{ $totalSchoolJp }} JP</strong>).
                Akun Admin & Kepsek dikelola di <a href="{{ route('admin.users.index') }}">Manajemen Pengguna</a>.
            </small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.teachers.template') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importTeacherModal">
                <i class="bi bi-upload me-1"></i> Import Excel
            </button>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createTeacherModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Guru
            </button>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari kode, nama guru, NIP/NUPTK, atau email..." value="{{ $search }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="per_page" class="form-select form-select-sm" title="Jumlah baris per halaman" onchange="this.form.submit()">
                        @foreach ($perPageOptions as $opt)
                            <option value="{{ $opt }}" @selected((string) $opt === $perPageOption)>
                                {{ $opt === 'all' ? 'Semua' : $opt.' / hal' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('admin.teachers.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="teachers">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="teachers">0</strong> guru dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="teachers"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
            </div>
            <form action="{{ route('admin.teachers.bulk-action') }}" method="POST" data-bulk-form="teachers" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="teachers" data-bulk-action="activate" data-bulk-confirm="Aktifkan :count akun guru terpilih?">
                    <i class="bi bi-check-circle me-1"></i> Aktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-secondary" data-bulk-trigger="teachers" data-bulk-action="deactivate" data-bulk-confirm="Nonaktifkan :count akun guru terpilih?">
                    <i class="bi bi-slash-circle me-1"></i> Nonaktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="teachers" data-bulk-action="delete" data-bulk-confirm="Hapus permanen :count data guru terpilih?">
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
                                <input type="checkbox" class="form-check-input" data-bulk-all="teachers" title="Pilih semua di halaman ini">
                            </th>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th style="width: 72px;" class="text-center">KD.</th>
                            <th>Nama Guru & NIP/NUPTK</th>
                            <th>Email Login</th>
                            <th>No. WhatsApp</th>
                            <th class="text-center">Beban JP/Mg</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($teachers as $teacher)
                            @php
                                $jp = $weeklyJpByTeacher->get($teacher->id, 0);
                                $palette = $teacher->matrixColorPalette();
                            @endphp
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" data-bulk-item="teachers" value="{{ $teacher->id }}">
                                </td>
                                <td class="text-center text-muted small">{{ ($teachers->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="text-center">
                                    @if ($teacher->teacher_code)
                                        <span class="badge fw-bold" style="background-color: {{ $palette['bg'] }}; color: {{ $palette['text'] }}; border: 1px solid {{ $palette['border'] }};">
                                            {{ $teacher->teacher_code }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $teacher->name }}</div>
                                    <small class="text-muted">NIP/NUPTK: {{ $teacher->nip ?? '-' }}</small>
                                </td>
                                <td>{{ $teacher->email }}</td>
                                <td class="font-monospace small">{{ $teacher->phone ?? '-' }}</td>
                                <td class="text-center">
                                    <a href="{{ route('admin.schedules.index', ['teacher_id' => $teacher->id]) }}" class="badge {{ $jp >= 24 ? 'text-bg-success' : ($jp > 0 ? 'text-bg-info' : 'badge-neutral') }} text-decoration-none" title="Lihat jadwal guru ini">
                                        {{ $jp }} JP
                                    </a>
                                </td>
                                <td>
                                    <span class="badge {{ $teacher->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $teacher->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editTeacherModal"
                                        data-action="{{ route('admin.teachers.update', $teacher) }}"
                                        data-code="{{ $teacher->teacher_code ?? '' }}"
                                        data-name="{{ $teacher->name }}"
                                        data-nip="{{ $teacher->nip ?? '' }}"
                                        data-phone="{{ $teacher->phone ?? '' }}"
                                        data-email="{{ $teacher->email }}"
                                        data-active="{{ $teacher->is_active ? '1' : '0' }}"
                                        title="Edit Guru">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('admin.teachers.destroy', $teacher) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data guru ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Guru"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data guru sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($teachers->total() > 0)
                        <tfoot class="fw-bold">
                            <tr>
                                <td colspan="5">Total Beban Mengajar Seluruh Guru (Tahun Ajaran Aktif)</td>
                                <td class="text-center"><span class="badge text-bg-primary">{{ $totalSchoolJp }} JP</span></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                @if ($teachers->total() > 0)
                    Menampilkan <strong>{{ $teachers->firstItem() }}</strong>–<strong>{{ $teachers->lastItem() }}</strong> dari <strong>{{ $teachers->total() }}</strong> guru
                @else
                    Menampilkan 0 guru
                @endif
            </div>
            @if ($teachers->hasPages())
                <div>{{ $teachers->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Reusable Edit Teacher Modal --}}
    <div class="modal fade" id="editTeacherModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editTeacherForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Data Guru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kode Guru (KD.)</label>
                            <input type="text" name="teacher_code" id="editTeacherCode" class="form-control text-uppercase" placeholder="1, 2, G01" maxlength="15">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Nama Lengkap + Gelar <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editTeacherName" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIP / NUPTK</label>
                            <input type="text" name="nip" id="editTeacherNip" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. WhatsApp</label>
                            <input type="text" name="phone" id="editTeacherPhone" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Login <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="editTeacherEmail" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password Baru (Opsional)</label>
                        <input type="password" name="password" id="editTeacherPassword" class="form-control" placeholder="Kosongkan jika tidak diubah">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editTeacherActive">
                        <label class="form-check-label" for="editTeacherActive">Guru Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="createTeacherModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.teachers.store') }}" method="POST" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Data Guru Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kode Guru (KD.)</label>
                            <input type="text" name="teacher_code" class="form-control text-uppercase" placeholder="Contoh: 1" maxlength="15">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Nama Lengkap + Gelar <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIP / NUPTK</label>
                            <input type="text" name="nip" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. WhatsApp</label>
                            <input type="text" name="phone" class="form-control" placeholder="0812xxxx / 62812xxxx">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Login <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createTeacherActive" checked>
                        <label class="form-check-label" for="createTeacherActive">Guru Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Guru</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="importTeacherModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.teachers.import') }}" method="POST" enctype="multipart/form-data" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Data Guru dari Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Kolom yang didukung: <code>kode</code> (opsional), <code>nama</code>, <code>nip</code>, <code>email</code>, <code>no_wa</code>, <code>password</code>. Seluruh baris otomatis terdaftar dengan peran <strong>Guru</strong>.</p>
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
    const editModal = document.getElementById('editTeacherModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editTeacherForm').action = btn.dataset.action;
        document.getElementById('editTeacherCode').value = btn.dataset.code || '';
        document.getElementById('editTeacherName').value = btn.dataset.name || '';
        document.getElementById('editTeacherNip').value = btn.dataset.nip || '';
        document.getElementById('editTeacherPhone').value = btn.dataset.phone || '';
        document.getElementById('editTeacherEmail').value = btn.dataset.email || '';
        document.getElementById('editTeacherPassword').value = '';
        document.getElementById('editTeacherActive').checked = btn.dataset.active === '1';
    });
});
</script>
@stop
