@extends('adminlte::page')

@section('title', 'Pembina Ekstrakurikuler')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Master Pembina &amp; Pelatih Ekstrakurikuler</h1>
            <small class="text-muted">
                Kelola akun login <strong>Pembina Eksternal (Non-Guru)</strong> secara terpisah agar tidak bercampur dengan Data Guru KBM, serta pantau <strong>Guru Internal</strong> yang membina ekskul.
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.coaches.template') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importCoachModal">
                <i class="bi bi-upload me-1"></i> Import Excel
            </button>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createCoachModal">
                <i class="bi bi-person-plus me-1"></i> Tambah Pembina Eksternal
            </button>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    {{-- Card 1: Pembina Eksternal (Non-Guru dengan Akun Login Khusus) --}}
    <div class="card card-outline card-warning shadow-sm mb-3">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama pembina, instansi/spesialisasi, email, atau WA..." value="{{ $search }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($perPageOptions as $opt)
                            <option value="{{ $opt }}" @selected((string) $opt === $perPageOption)>
                                {{ $opt === 'all' ? 'Semua' : $opt.' / hal' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('admin.coaches.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>

        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="coaches">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="coaches">0</strong> pembina dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="coaches">
                    <i class="bi bi-x-lg me-1"></i> Batal Pilih
                </button>
            </div>
            <form action="{{ route('admin.coaches.bulk-action') }}" method="POST" data-bulk-form="coaches" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="coaches" data-bulk-action="activate" data-bulk-confirm="Aktifkan :count akun pembina terpilih?">
                    <i class="bi bi-check-circle me-1"></i> Aktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-secondary" data-bulk-trigger="coaches" data-bulk-action="deactivate" data-bulk-confirm="Nonaktifkan :count akun pembina terpilih?">
                    <i class="bi bi-slash-circle me-1"></i> Nonaktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="coaches" data-bulk-action="delete" data-bulk-confirm="Hapus permanen :count akun pembina eksternal terpilih?">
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
                                <input type="checkbox" class="form-check-input" data-bulk-all="coaches" title="Pilih semua">
                            </th>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th>Nama Pembina &amp; Instansi / Spesialisasi</th>
                            <th>Email Login</th>
                            <th>No. WhatsApp</th>
                            <th>Ekskul Binaan ({{ $activeYear?->name ?? '-' }})</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($externalCoaches as $coach)
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" data-bulk-item="coaches" value="{{ $coach->id }}">
                                </td>
                                <td class="text-center text-muted small">{{ ($externalCoaches->firstItem() ?? 1) + $loop->index }}</td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $coach->name }}
                                        <span class="badge text-bg-warning ms-1">Eksternal</span>
                                    </div>
                                    <small class="text-muted">{{ $coach->coach_institution ?: 'Pelatih / Pembina Luar Sekolah' }}</small>
                                </td>
                                <td class="small">{{ $coach->email }}</td>
                                <td class="font-monospace small">{{ $coach->phone ?? '-' }}</td>
                                <td>
                                    @forelse ($coach->coachedExtracurriculars as $ek)
                                        <span class="badge badge-rombel me-1 mb-1">{{ $ek->name }}</span>
                                    @empty
                                        <span class="text-muted small">Belum ditugaskan</span>
                                    @endforelse
                                </td>
                                <td>
                                    <span class="badge {{ $coach->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $coach->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editCoachModal"
                                        data-action="{{ route('admin.coaches.update', $coach) }}"
                                        data-name="{{ $coach->name }}"
                                        data-email="{{ $coach->email }}"
                                        data-phone="{{ $coach->phone ?? '' }}"
                                        data-institution="{{ $coach->coach_institution ?? '' }}"
                                        data-active="{{ $coach->is_active ? '1' : '0' }}"
                                        data-ekskuls="{{ $coach->coachedExtracurriculars->pluck('id')->implode(',') }}"
                                        title="Edit Pembina">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('admin.coaches.destroy', $coach) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus akun pembina eksternal ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Belum ada akun Pembina Eksternal. Klik <strong>Tambah Pembina Eksternal</strong> untuk membuat akun pelatih dari luar sekolah (PPI, PMI, Kwarran, Pelatih Futsal, dll.).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">
                @if ($externalCoaches->total() > 0)
                    Menampilkan <strong>{{ $externalCoaches->firstItem() }}–{{ $externalCoaches->lastItem() }}</strong> dari <strong>{{ $externalCoaches->total() }}</strong> pembina eksternal
                @else
                    Menampilkan 0 pembina eksternal
                @endif
            </small>
            @if ($externalCoaches->hasPages())
                <div>{{ $externalCoaches->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Card 2: Ringkasan Guru Internal yang Membina Ekstrakurikuler --}}
    <div class="card card-outline card-info shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h3 class="card-title mb-0"><i class="bi bi-person-badge me-1"></i> Guru Internal Pembina Ekstrakurikuler</h3>
                <div class="small text-muted">Guru sekolah yang ditugaskan membina ekskul tetap memakai 1 akun login (bisa mengisi Jurnal KBM sekaligus Jurnal Ekskul).</div>
            </div>
            <a href="{{ route('admin.extracurriculars.index') }}" class="btn btn-sm btn-outline-info ms-auto">
                <i class="bi bi-sliders me-1"></i> Atur Penugasan di Master Ekskul
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th>Nama Guru &amp; NIP</th>
                            <th>Email</th>
                            <th>No. WhatsApp</th>
                            <th>Ekskul Binaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($internalTeacherCoaches as $teacher)
                            <tr>
                                <td class="text-center text-muted small">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $teacher->name }}
                                        <span class="badge text-bg-info ms-1">Guru Internal</span>
                                    </div>
                                    <small class="text-muted">NIP: {{ $teacher->nip ?? '-' }}</small>
                                </td>
                                <td class="small">{{ $teacher->email }}</td>
                                <td class="font-monospace small">{{ $teacher->phone ?? '-' }}</td>
                                <td>
                                    @foreach ($teacher->coachedExtracurriculars as $ek)
                                        <span class="badge badge-rombel me-1 mb-1">{{ $ek->name }}</span>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3 small">Belum ada guru internal yang ditugaskan sebagai pembina pada tahun ajaran aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Create External Coach Modal --}}
    <div class="modal fade" id="createCoachModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.coaches.store') }}" method="POST" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Pembina Ekskul (Eksternal)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap Pembina / Pelatih <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Ahmad Fauzan" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Instansi / Spesialisasi</label>
                            <input type="text" name="coach_institution" class="form-control" placeholder="Mis. PPI / PMI / Pelatih Futsal">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. WhatsApp</label>
                            <input type="text" name="phone" class="form-control" placeholder="0812xxxxxxxx">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Login <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" minlength="6" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tugaskan ke Ekstrakurikuler (Opsional)</label>
                        <div class="border rounded p-2" style="max-height: 140px; overflow-y: auto;">
                            @forelse ($activeExtracurriculars as $ek)
                                <label class="form-check d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                                    <input type="checkbox" name="extracurricular_ids[]" value="{{ $ek->id }}" class="form-check-input ms-0 mt-0">
                                    <span class="small">{{ $ek->name }} <span class="text-muted">({{ $ek->code }})</span></span>
                                </label>
                            @empty
                                <span class="text-muted small">Belum ada ekstrakurikuler aktif.</span>
                            @endforelse
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createCoachActive" checked>
                        <label class="form-check-label" for="createCoachActive">Akun Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Pembina</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reusable Edit External Coach Modal --}}
    <div class="modal fade" id="editCoachModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editCoachForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Pembina Ekskul</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editCoachName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Instansi / Spesialisasi</label>
                            <input type="text" name="coach_institution" id="editCoachInstitution" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. WhatsApp</label>
                            <input type="text" name="phone" id="editCoachPhone" class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Login <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editCoachEmail" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password Baru (Opsional)</label>
                            <input type="password" name="password" id="editCoachPassword" class="form-control" placeholder="Kosongkan jika tetap">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ekstrakurikuler Binaan</label>
                        <div class="border rounded p-2" style="max-height: 140px; overflow-y: auto;">
                            @forelse ($activeExtracurriculars as $ek)
                                <label class="form-check d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                                    <input type="checkbox" name="extracurricular_ids[]" value="{{ $ek->id }}" class="form-check-input ms-0 mt-0 edit-coach-ekskul-cb">
                                    <span class="small">{{ $ek->name }} <span class="text-muted">({{ $ek->code }})</span></span>
                                </label>
                            @empty
                                <span class="text-muted small">Belum ada ekstrakurikuler aktif.</span>
                            @endforelse
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editCoachActive">
                        <label class="form-check-label" for="editCoachActive">Akun Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Import External Coaches Modal --}}
    <div class="modal fade" id="importCoachModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.coaches.import') }}" method="POST" enctype="multipart/form-data" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Pembina Ekskul (Eksternal)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <div class="fw-semibold mb-1">Kolom Excel / CSV yang didukung:</div>
                        <div>• <code>nama</code> &amp; <code>email</code> (wajib)</div>
                        <div>• <code>no_wa</code>, <code>instansi</code> (spesialisasi), <code>ekskul</code> (mis. <strong>FUTSAL</strong> atau <strong>PRAMUKA, PMR</strong>), <code>password</code> (default <code>password123</code>)</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Excel / CSV <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <a href="{{ route('admin.coaches.template') }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-download me-1"></i> Unduh Template Pembina Ekskul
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
    const editModal = document.getElementById('editCoachModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editCoachForm').action = btn.dataset.action;
        document.getElementById('editCoachName').value = btn.dataset.name || '';
        document.getElementById('editCoachEmail').value = btn.dataset.email || '';
        document.getElementById('editCoachPhone').value = btn.dataset.phone || '';
        document.getElementById('editCoachInstitution').value = btn.dataset.institution || '';
        document.getElementById('editCoachPassword').value = '';
        document.getElementById('editCoachActive').checked = btn.dataset.active === '1';

        const assignedIds = (btn.dataset.ekskuls || '').split(',').filter(Boolean);
        document.querySelectorAll('.edit-coach-ekskul-cb').forEach(function (cb) {
            cb.checked = assignedIds.includes(cb.value);
        });
    });
});
</script>
@stop
