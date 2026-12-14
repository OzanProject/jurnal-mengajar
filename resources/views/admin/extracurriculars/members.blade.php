@extends('adminlte::page')

@section('title', 'Anggota Ekskul — '.$extracurricular->name)

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Anggota Ekstrakurikuler: {{ $extracurricular->name }}</h1>
            <small class="text-muted">
                <span class="badge {{ $extracurricular->category->badgeClass() }}">{{ $extracurricular->category->label() }}</span>
                • Pembina: <strong>{{ $extracurricular->coach_display_name }}</strong>
                • Jadwal: <strong>{{ $extracurricular->schedule_summary }}</strong>
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.extracurriculars.members.template', $extracurricular) }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Excel
            </a>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importEkskulMembersModal">
                <i class="bi bi-upload me-1"></i> Import Anggota Excel
            </button>
            <a href="{{ route('admin.extracurriculars.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 align-items-start">
        <div class="col-lg-5">
            <div class="card card-outline card-primary shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-person-plus me-1"></i> Tambah Anggota Lintas Kelas</h3>
                </div>
                <div class="card-body border-bottom py-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-5">
                            <select id="liveClassroomFilter" class="form-select form-select-sm" title="Filter berdasarkan kelas">
                                <option value="">Semua Kelas</option>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}" @selected($classroomFilter === $classroom->id)>{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" id="liveStudentSearch" class="form-control" placeholder="Ketik sebagian nama / NISN..." value="{{ $search }}" autocomplete="off">
                                <button type="button" id="clearLiveSearchBtn" class="btn btn-outline-secondary d-none" title="Hapus pencarian">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-1">Pencarian instan tanpa reload halaman — centang tetap tersimpan saat mencari siswa lain.</small>
                </div>
                <form action="{{ route('admin.extracurriculars.members.store', $extracurricular) }}" method="POST" id="addMembersForm">
                    @csrf
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold">
                                Tampil <strong id="visibleStudentCount">{{ $availableStudents->count() }}</strong> dari {{ $availableStudents->count() }} siswa
                            </span>
                            <div class="d-flex gap-2 small">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="pickAllStudents">Pilih Tampil</button>
                                <span class="text-muted">|</span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-secondary" id="clearAllStudents">Batal Pilih</button>
                            </div>
                        </div>

                        <div id="selectedStudentsTray" class="d-none mb-2 p-2 rounded border bg-body-tertiary">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="fw-semibold text-primary"><i class="bi bi-check2-circle me-1"></i>Dipilih: <span id="selectedStudentsCount">0</span> siswa</small>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger small" id="trayClearAll">Kosongkan</button>
                            </div>
                            <div id="selectedStudentsChips" class="d-flex flex-wrap gap-1" style="max-height: 84px; overflow-y: auto;"></div>
                        </div>

                        <div class="border rounded p-2 mb-3" style="max-height: 290px; overflow-y: auto;" id="availableStudentsList">
                            @forelse ($availableStudents as $student)
                                @php
                                    $className = $student->classroom?->name ?? '-';
                                    $searchHaystack = strtolower(trim($student->name.' '.$student->nisn.' '.$className));
                                @endphp
                                <label
                                    class="form-check d-flex align-items-center justify-content-between gap-2 py-1 px-1 mb-0 border-bottom pick-student-row"
                                    style="cursor: pointer;"
                                    data-classroom-id="{{ $student->classroom_id }}"
                                    data-search="{{ $searchHaystack }}"
                                >
                                    <div class="d-flex align-items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="student_ids[]"
                                            value="{{ $student->id }}"
                                            class="form-check-input ms-0 mt-0 pick-student-cb"
                                            data-name="{{ $student->name }}"
                                            data-classroom="{{ $className }}"
                                        >
                                        <div class="small">
                                            <div class="fw-semibold">{{ $student->name }}</div>
                                            <span class="text-muted font-monospace">{{ $student->nisn }}</span>
                                        </div>
                                    </div>
                                    <span class="badge badge-rombel">{{ $className }}</span>
                                </label>
                            @empty
                                <div class="text-center text-muted small py-3">Semua siswa aktif sudah terdaftar di ekstrakurikuler ini.</div>
                            @endforelse
                            <div id="liveSearchEmptyMsg" class="text-center text-muted small py-3 d-none">
                                Tidak ada siswa yang cocok dengan kata kunci / filter kelas ini.
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small">Jabatan / Peran Awal</label>
                            <select name="role_title" class="form-select form-select-sm">
                                @foreach ($roleTitles as $roleTitle)
                                    <option value="{{ $roleTitle }}" @selected($roleTitle === 'Anggota')>{{ $roleTitle }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" id="submitPickedStudentsBtn" class="btn btn-primary w-100" @disabled($availableStudents->isEmpty())>
                            <i class="bi bi-plus-lg me-1"></i> <span id="submitPickedStudentsLabel">Tambahkan Siswa Terpilih</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card card-outline card-info shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0"><i class="bi bi-people-fill me-1"></i> Daftar Anggota Terdaftar</h3>
                    <span class="badge text-bg-info ms-auto">Total: {{ $members->count() }} Siswa</span>
                </div>
                <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="ekskul-members">
                    <div class="d-flex align-items-center gap-2 small fw-semibold">
                        <i class="bi bi-check2-square"></i>
                        <span><strong data-bulk-count="ekskul-members">0</strong> anggota dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="ekskul-members">
                            <i class="bi bi-x-lg me-1"></i> Batal Pilih
                        </button>
                    </div>
                    <form action="{{ route('admin.extracurriculars.members.bulk-action', $extracurricular) }}" method="POST" data-bulk-form="ekskul-members">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="ekskul-members" data-bulk-action="delete" data-bulk-confirm="Keluarkan :count anggota terpilih dari ekskul ini?">
                            <i class="bi bi-trash me-1"></i> Keluarkan Terpilih
                        </button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 38px;" class="text-center">
                                        <input type="checkbox" class="form-check-input" data-bulk-all="ekskul-members" title="Pilih semua anggota">
                                    </th>
                                    <th style="width: 44px;" class="text-center">No</th>
                                    <th>Siswa</th>
                                    <th>Kelas</th>
                                    <th>Jabatan / Peran</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($members as $member)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input" data-bulk-item="ekskul-members" value="{{ $member->id }}">
                                        </td>
                                        <td class="text-center text-muted small">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $member->student?->name }}
                                                @if ($member->role_title !== 'Anggota')
                                                    <span class="badge text-bg-warning ms-1">{{ $member->role_title }}</span>
                                                @endif
                                            </div>
                                            <small class="text-muted font-monospace">{{ $member->student?->nisn }}</small>
                                        </td>
                                        <td><span class="badge badge-rombel">{{ $member->student?->classroom?->name ?? '-' }}</span></td>
                                        <td>
                                            <form action="{{ route('admin.extracurriculars.members.update', [$extracurricular, $member]) }}" method="POST" class="d-flex gap-1 align-items-center">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="is_active" value="1">
                                                <select name="role_title" class="form-select form-select-sm" style="min-width: 120px;" onchange="this.form.submit()">
                                                    @foreach ($roleTitles as $roleTitle)
                                                        <option value="{{ $roleTitle }}" @selected($member->role_title === $roleTitle)>{{ $roleTitle }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form action="{{ route('admin.extracurriculars.members.destroy', [$extracurricular, $member]) }}" method="POST" class="d-inline" onsubmit="return confirm('Keluarkan siswa ini dari ekstrakurikuler?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Keluarkan"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada anggota terdaftar. Pilih siswa dari panel kiri.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Import Members for This Extracurricular Modal --}}
    <div class="modal fade" id="importEkskulMembersModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.extracurriculars.members.import', $extracurricular) }}" method="POST" enctype="multipart/form-data" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Anggota {{ $extracurricular->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <div class="fw-semibold mb-1">Format kolom Excel / CSV yang didukung:</div>
                        <div>• <code>nisn</code> (utama) atau <code>nama_siswa</code> — dicocokkan ke Data Siswa tahun ajaran ini</div>
                        <div>• <code>jabatan</code> (opsional) — mis. <em>Ketua / Pratama</em>, <em>Sekretaris</em>, default <em>Anggota</em></div>
                        <div class="mt-1">Siswa yang sudah terdaftar akan diperbarui jabatannya tanpa duplikat.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Excel / CSV <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted">Maksimal 5 MB (<code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code>).</small>
                    </div>
                    <a href="{{ route('admin.extracurriculars.members.template', $extracurricular) }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-download me-1"></i> Unduh Template Excel {{ $extracurricular->name }}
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
    const classFilter = document.getElementById('liveClassroomFilter');
    const searchInput = document.getElementById('liveStudentSearch');
    const clearSearchBtn = document.getElementById('clearLiveSearchBtn');
    const rows = Array.from(document.querySelectorAll('.pick-student-row'));
    const checkboxes = Array.from(document.querySelectorAll('.pick-student-cb'));
    const visibleCountEl = document.getElementById('visibleStudentCount');
    const emptyMsgEl = document.getElementById('liveSearchEmptyMsg');
    const trayEl = document.getElementById('selectedStudentsTray');
    const trayCountEl = document.getElementById('selectedStudentsCount');
    const trayChipsEl = document.getElementById('selectedStudentsChips');
    const submitLabelEl = document.getElementById('submitPickedStudentsLabel');
    const submitBtn = document.getElementById('submitPickedStudentsBtn');

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    }

    function applyFilter() {
        const selectedClass = classFilter ? classFilter.value : '';
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const tokens = query ? query.split(/\s+/).filter(Boolean) : [];

        if (clearSearchBtn) {
            clearSearchBtn.classList.toggle('d-none', query === '');
        }

        let visible = 0;
        rows.forEach(function (row) {
            const matchesClass = !selectedClass || row.dataset.classroomId === selectedClass;
            const haystack = row.dataset.search || '';
            const matchesQuery = tokens.every(function (t) { return haystack.includes(t); });
            const show = matchesClass && matchesQuery;

            row.classList.toggle('d-none', !show);
            row.classList.toggle('d-flex', show);
            if (show) visible++;
        });

        if (visibleCountEl) visibleCountEl.textContent = String(visible);
        if (emptyMsgEl && rows.length > 0) {
            emptyMsgEl.classList.toggle('d-none', visible > 0);
        }
    }

    function syncSelectedTray() {
        const checked = checkboxes.filter(function (cb) { return cb.checked; });
        const count = checked.length;

        if (trayCountEl) trayCountEl.textContent = String(count);
        if (trayEl) trayEl.classList.toggle('d-none', count === 0);
        if (submitLabelEl) {
            submitLabelEl.textContent = count > 0
                ? 'Tambahkan ' + count + ' Siswa Terpilih'
                : 'Tambahkan Siswa Terpilih';
        }
        if (submitBtn && rows.length > 0) {
            submitBtn.disabled = count === 0;
        }

        if (trayChipsEl) {
            trayChipsEl.innerHTML = checked.map(function (cb) {
                return '<span class="badge text-bg-primary d-inline-flex align-items-center gap-1">'
                    + escapeHtml(cb.dataset.name) + ' (' + escapeHtml(cb.dataset.classroom) + ')'
                    + '<button type="button" class="btn-close btn-close-white ms-1" style="font-size: 0.55rem;" data-unpick-id="' + escapeHtml(cb.value) + '" aria-label="Hapus"></button>'
                    + '</span>';
            }).join('');

            trayChipsEl.querySelectorAll('[data-unpick-id]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const target = checkboxes.find(function (cb) { return cb.value === btn.dataset.unpickId; });
                    if (target) {
                        target.checked = false;
                        syncSelectedTray();
                    }
                });
            });
        }
    }

    if (classFilter) classFilter.addEventListener('change', applyFilter);
    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });
    }
    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            applyFilter();
        });
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', syncSelectedTray);
    });

    document.getElementById('pickAllStudents')?.addEventListener('click', function () {
        rows.forEach(function (row) {
            if (!row.classList.contains('d-none')) {
                const cb = row.querySelector('.pick-student-cb');
                if (cb) cb.checked = true;
            }
        });
        syncSelectedTray();
    });

    function clearAllPicked() {
        checkboxes.forEach(function (cb) { cb.checked = false; });
        syncSelectedTray();
    }

    document.getElementById('clearAllStudents')?.addEventListener('click', clearAllPicked);
    document.getElementById('trayClearAll')?.addEventListener('click', clearAllPicked);

    applyFilter();
    syncSelectedTray();
});
</script>
@stop
