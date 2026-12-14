@extends('adminlte::page')

@section('title', 'Master Ekstrakurikuler')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Master Kegiatan Ekstrakurikuler</h1>
            <small class="text-muted">Kelola ekskul (Pramuka, Paskibra, PMR, Futsal, dll.), pembina, jadwal latihan, dan keanggotaan siswa lintas kelas.</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.extracurriculars.members-all.template') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Anggota
            </a>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importAllEkskulMembersModal">
                <i class="bi bi-upload me-1"></i> Import Anggota Massal
            </button>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createEkskulModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Ekstrakurikuler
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
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari kode, nama ekskul, lokasi..." value="{{ $search }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="academic_year_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($year->id === $selectedYearId)>{{ $year->display_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->value }}" @selected($categoryFilter === $cat->value)>{{ $cat->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('admin.extracurriculars.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>

        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="extracurriculars">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="extracurriculars">0</strong> ekskul dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="extracurriculars">
                    <i class="bi bi-x-lg me-1"></i> Batal Pilih
                </button>
            </div>
            <form action="{{ route('admin.extracurriculars.bulk-action') }}" method="POST" data-bulk-form="extracurriculars" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="extracurriculars" data-bulk-action="activate" data-bulk-confirm="Aktifkan :count ekstrakurikuler terpilih?">
                    <i class="bi bi-check-circle me-1"></i> Aktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-secondary" data-bulk-trigger="extracurriculars" data-bulk-action="deactivate" data-bulk-confirm="Nonaktifkan :count ekstrakurikuler terpilih?">
                    <i class="bi bi-slash-circle me-1"></i> Nonaktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="extracurriculars" data-bulk-action="delete" data-bulk-confirm="Hapus permanen :count ekstrakurikuler beserta anggota dan jurnalnya?">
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
                                <input type="checkbox" class="form-check-input" data-bulk-all="extracurriculars" title="Pilih semua">
                            </th>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th>Ekstrakurikuler</th>
                            <th>Kategori</th>
                            <th>Pembina / Pelatih</th>
                            <th>Jadwal &amp; Lokasi</th>
                            <th class="text-center">Anggota</th>
                            <th class="text-center">Jurnal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($extracurriculars as $ekskul)
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" data-bulk-item="extracurriculars" value="{{ $ekskul->id }}">
                                </td>
                                <td class="text-center text-muted small">{{ ($extracurriculars->firstItem() ?? 1) + $loop->index }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $ekskul->name }}</div>
                                    <span class="badge badge-neutral">{{ $ekskul->code }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $ekskul->category->badgeClass() }}">{{ $ekskul->category->label() }}</span>
                                </td>
                                <td class="small">{{ $ekskul->coach_display_name }}</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $ekskul->schedule_summary }}</div>
                                    <span class="text-muted">{{ $ekskul->location ?: '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.extracurriculars.members', $ekskul) }}" class="badge text-bg-primary text-decoration-none" title="Kelola Anggota">
                                        <i class="bi bi-people me-1"></i>{{ $ekskul->active_members_count }}
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-neutral">{{ $ekskul->journals_count }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $ekskul->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $ekskul->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.extracurriculars.members', $ekskul) }}" class="btn btn-sm btn-outline-info" title="Kelola Anggota Ekskul">
                                        <i class="bi bi-people"></i>
                                    </a>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editEkskulModal"
                                        data-action="{{ route('admin.extracurriculars.update', $ekskul) }}"
                                        data-year="{{ $ekskul->academic_year_id }}"
                                        data-code="{{ $ekskul->code }}"
                                        data-name="{{ $ekskul->name }}"
                                        data-category="{{ $ekskul->category->value }}"
                                        data-coach-ids="{{ $ekskul->coaches->pluck('id')->whenEmpty(fn ($c) => $ekskul->coach_id ? collect([$ekskul->coach_id]) : $c)->implode(',') }}"
                                        data-external-coach="{{ $ekskul->external_coach_name ?? '' }}"
                                        data-day="{{ $ekskul->schedule_day ?? '' }}"
                                        data-start="{{ $ekskul->start_time ? substr((string) $ekskul->start_time, 0, 5) : '' }}"
                                        data-end="{{ $ekskul->end_time ? substr((string) $ekskul->end_time, 0, 5) : '' }}"
                                        data-location="{{ $ekskul->location ?? '' }}"
                                        data-description="{{ $ekskul->description ?? '' }}"
                                        data-active="{{ $ekskul->is_active ? '1' : '0' }}"
                                        title="Edit Ekskul">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('admin.extracurriculars.destroy', $ekskul) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus ekstrakurikuler ini beserta seluruh anggota dan jurnalnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">Belum ada kegiatan ekstrakurikuler pada tahun ajaran ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($extracurriculars->hasPages())
            <div class="card-footer">{{ $extracurriculars->links() }}</div>
        @endif
    </div>

    {{-- Create Extracurricular Modal --}}
    <div class="modal fade" id="createEkskulModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="{{ route('admin.extracurriculars.store') }}" method="POST" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-trophy me-2 text-primary"></i>Tambah Kegiatan Ekstrakurikuler</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
                            <select name="academic_year_id" class="form-select" required>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}" @selected($year->id === ($selectedYearId ?: $activeYear?->id))>{{ $year->display_label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" placeholder="PASKIBRA" maxlength="20" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Ekstrakurikuler <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Paskibra, Pramuka, PMR, Futsal, Rohis" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold mb-0">Pilih Pembina (Bisa Pilih Lebih dari 1 — Guru Internal &amp; Pembina Eksternal)</label>
                            <a href="{{ route('admin.coaches.index') }}" class="small text-decoration-none">+ Kelola Pembina Eksternal</a>
                        </div>
                        <div class="border rounded p-2" style="max-height: 155px; overflow-y: auto;">
                            @if ($internalTeachers->isNotEmpty())
                                <div class="small fw-bold text-primary mb-1">Guru Internal Sekolah</div>
                                @foreach ($internalTeachers as $coach)
                                    <label class="form-check d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                                        <input type="checkbox" name="coach_ids[]" value="{{ $coach->id }}" class="form-check-input ms-0 mt-0">
                                        <span class="small">{{ $coach->name }}</span>
                                    </label>
                                @endforeach
                            @endif
                            @if ($externalCoaches->isNotEmpty())
                                <div class="small fw-bold text-warning mt-2 mb-1">Pembina Eksternal (Non-Guru)</div>
                                @foreach ($externalCoaches as $coach)
                                    <label class="form-check d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                                        <input type="checkbox" name="coach_ids[]" value="{{ $coach->id }}" class="form-check-input ms-0 mt-0">
                                        <span class="small">{{ $coach->name }} @if($coach->coach_institution)<span class="text-muted">({{ $coach->coach_institution }})</span>@endif</span>
                                    </label>
                                @endforeach
                            @endif
                            @if ($internalTeachers->isEmpty() && $externalCoaches->isEmpty())
                                <span class="text-muted small">Belum ada akun guru atau pembina aktif.</span>
                            @endif
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan Nama Pelatih Tanpa Akun Login (Opsional)</label>
                        <input type="text" name="external_coach_name" class="form-control" placeholder="Isi jika ada pelatih tamu yang tidak dibuatkan akun login">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Hari Latihan Rutin</label>
                            <select name="schedule_day" class="form-select">
                                <option value="">Fleksibel</option>
                                @foreach ($days as $num => $label)
                                    <option value="{{ $num }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai</label>
                            <input type="time" name="start_time" class="form-control" value="14:30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai</label>
                            <input type="time" name="end_time" class="form-control" value="16:30">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Lokasi / Tempat Latihan</label>
                        <input type="text" name="location" class="form-control" placeholder="Contoh: Lapangan Utama, Aula, Ruang UKS">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi / Program Kerja Singkat</label>
                        <textarea name="description" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createEkskulActive" checked>
                        <label class="form-check-label" for="createEkskulActive">Status Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reusable Edit Extracurricular Modal --}}
    <div class="modal fade" id="editEkskulModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="editEkskulForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Kegiatan Ekstrakurikuler</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
                            <select name="academic_year_id" id="editEkskulYear" class="form-select" required>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}">{{ $year->display_label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="editEkskulCode" class="form-control text-uppercase" maxlength="20" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select name="category" id="editEkskulCategory" class="form-select" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Ekstrakurikuler <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editEkskulName" class="form-control" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold mb-0">Pembina Ekskul (Guru Internal &amp; Pembina Eksternal)</label>
                            <a href="{{ route('admin.coaches.index') }}" class="small text-decoration-none">+ Kelola Pembina Eksternal</a>
                        </div>
                        <div class="border rounded p-2" style="max-height: 155px; overflow-y: auto;">
                            @if ($internalTeachers->isNotEmpty())
                                <div class="small fw-bold text-primary mb-1">Guru Internal Sekolah</div>
                                @foreach ($internalTeachers as $coach)
                                    <label class="form-check d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                                        <input type="checkbox" name="coach_ids[]" value="{{ $coach->id }}" class="form-check-input ms-0 mt-0 edit-ekskul-coach-cb">
                                        <span class="small">{{ $coach->name }}</span>
                                    </label>
                                @endforeach
                            @endif
                            @if ($externalCoaches->isNotEmpty())
                                <div class="small fw-bold text-warning mt-2 mb-1">Pembina Eksternal (Non-Guru)</div>
                                @foreach ($externalCoaches as $coach)
                                    <label class="form-check d-flex align-items-center gap-2 mb-1" style="cursor: pointer;">
                                        <input type="checkbox" name="coach_ids[]" value="{{ $coach->id }}" class="form-check-input ms-0 mt-0 edit-ekskul-coach-cb">
                                        <span class="small">{{ $coach->name }} @if($coach->coach_institution)<span class="text-muted">({{ $coach->coach_institution }})</span>@endif</span>
                                    </label>
                                @endforeach
                            @endif
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan Nama Pelatih Tanpa Akun Login (Opsional)</label>
                        <input type="text" name="external_coach_name" id="editEkskulExternalCoach" class="form-control">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Hari Latihan Rutin</label>
                            <select name="schedule_day" id="editEkskulDay" class="form-select">
                                <option value="">Fleksibel</option>
                                @foreach ($days as $num => $label)
                                    <option value="{{ $num }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai</label>
                            <input type="time" name="start_time" id="editEkskulStart" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai</label>
                            <input type="time" name="end_time" id="editEkskulEnd" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Lokasi / Tempat Latihan</label>
                        <input type="text" name="location" id="editEkskulLocation" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="description" id="editEkskulDesc" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editEkskulActive">
                        <label class="form-check-label" for="editEkskulActive">Status Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Bulk Import Members Across Extracurriculars Modal --}}
    <div class="modal fade" id="importAllEkskulMembersModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.extracurriculars.members-all.import') }}" method="POST" enctype="multipart/form-data" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Massal Anggota Ekstrakurikuler</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <div class="fw-semibold mb-1">Format kolom Excel / CSV yang didukung:</div>
                        <div>• <code>nisn</code> (utama) atau <code>nama_siswa</code> — harus sudah terdaftar di Data Siswa</div>
                        <div>• <code>ekskul</code> (atau <code>kode_ekskul</code>) — isi kode/nama ekskul, mis. <strong>PASKIBRA</strong> atau multi ekskul: <strong>PRAMUKA, FUTSAL</strong></div>
                        <div>• <code>jabatan</code> (opsional) — contoh: <em>Ketua / Pratama</em>, <em>Kapten Tim</em>, default <em>Anggota</em></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Excel / CSV <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted">Maksimal 5 MB (<code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code>).</small>
                    </div>
                    <a href="{{ route('admin.extracurriculars.members-all.template') }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-download me-1"></i> Unduh Template Excel Anggota Massal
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
    const editModal = document.getElementById('editEkskulModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editEkskulForm').action = btn.dataset.action;
        document.getElementById('editEkskulYear').value = btn.dataset.year || '';
        document.getElementById('editEkskulCode').value = btn.dataset.code || '';
        document.getElementById('editEkskulName').value = btn.dataset.name || '';
        document.getElementById('editEkskulCategory').value = btn.dataset.category || 'pilihan';
        const selectedCoaches = (btn.dataset.coachIds || '').split(',').filter(Boolean);
        document.querySelectorAll('.edit-ekskul-coach-cb').forEach(function (cb) {
            cb.checked = selectedCoaches.includes(cb.value);
        });
        document.getElementById('editEkskulExternalCoach').value = btn.dataset.externalCoach || '';
        document.getElementById('editEkskulDay').value = btn.dataset.day || '';
        document.getElementById('editEkskulStart').value = btn.dataset.start || '';
        document.getElementById('editEkskulEnd').value = btn.dataset.end || '';
        document.getElementById('editEkskulLocation').value = btn.dataset.location || '';
        document.getElementById('editEkskulDesc').value = btn.dataset.description || '';
        document.getElementById('editEkskulActive').checked = btn.dataset.active === '1';
    });
});
</script>
@stop
