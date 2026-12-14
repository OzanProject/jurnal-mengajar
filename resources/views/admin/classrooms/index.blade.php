@extends('adminlte::page')

@section('title', 'Master Kelas & Wali Kelas')

@section('content_header')
    <h1 class="h4 mb-0 fw-semibold">Master Kelas & Wali Kelas</h1>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-secondary"><i class="bi bi-door-open"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Rombel / Kelas</span>
                    <span class="info-box-number">{{ $totals['classrooms'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-primary"><i class="bi bi-gender-male"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Laki-laki (L)</span>
                    <span class="info-box-number">{{ $totals['male'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-danger"><i class="bi bi-gender-female"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Perempuan (P)</span>
                    <span class="info-box-number">{{ $totals['female'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-success"><i class="bi bi-people-fill"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Keseluruhan Siswa</span>
                    <span class="info-box-number">{{ $totals['total'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 align-items-start">
        <div class="col-lg-4">
            <div class="card card-outline card-primary shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header"><h3 class="card-title">Tambah Kelas / Rombel</h3></div>
                <form action="{{ route('admin.classrooms.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
                            <select name="academic_year_id" class="form-select" required>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}" @selected($year->id === ($selectedYearId ?: $activeYear?->id))>{{ $year->display_label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-5">
                                <label class="form-label fw-semibold">Tingkat <span class="text-danger">*</span></label>
                                <input type="text" name="grade_level" class="form-control" placeholder="X / 7 / 1" value="{{ old('grade_level') }}" required>
                            </div>
                            <div class="col-7">
                                <label class="form-label fw-semibold">Nama Rombel <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="X-RPL-1 / 7A" value="{{ old('name') }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Wali Kelas (Eskalasi Alpa)</label>
                            <select name="homeroom_teacher_id" class="form-select">
                                <option value="">— Belum Ditunjuk —</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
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
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title">Daftar Kelas & Rekap Jumlah Siswa</h3>
                    <form method="GET" class="d-flex gap-2 ms-auto">
                        <select name="academic_year_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}" @selected($year->id === $selectedYearId)>{{ $year->display_label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="classrooms">
                    <div class="d-flex align-items-center gap-2 small fw-semibold">
                        <i class="bi bi-check2-square"></i>
                        <span><strong data-bulk-count="classrooms">0</strong> kelas dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="classrooms"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
                    </div>
                    <form action="{{ route('admin.classrooms.bulk-action') }}" method="POST" data-bulk-form="classrooms" class="d-flex align-items-center gap-2">
                        @csrf
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="classrooms" data-bulk-action="delete" data-bulk-confirm="Hapus :count kelas terpilih beserta data siswa di dalamnya?">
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
                                        <input type="checkbox" class="form-check-input" data-bulk-all="classrooms" title="Pilih semua di halaman ini">
                                    </th>
                                    <th style="width: 48px;" class="text-center">No</th>
                                    <th>Rombel</th>
                                    <th>Tingkat</th>
                                    <th>Wali Kelas</th>
                                    <th class="text-center" title="Laki-laki">L</th>
                                    <th class="text-center" title="Perempuan">P</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($classrooms as $classroom)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input" data-bulk-item="classrooms" value="{{ $classroom->id }}">
                                        </td>
                                        <td class="text-center text-muted small">{{ ($classrooms->firstItem() ?? 1) + $loop->index }}</td>
                                        <td class="fw-semibold">
                                            <a href="{{ route('admin.students.index', ['classroom_id' => $classroom->id]) }}" class="text-decoration-none">
                                                {{ $classroom->name }}
                                            </a>
                                        </td>
                                        <td><span class="badge badge-neutral">{{ $classroom->grade_level }}</span></td>
                                        <td>{{ $classroom->homeroomTeacher?->name ?? '-' }}</td>
                                        <td class="text-center">
                                            <span class="badge text-bg-primary">{{ $classroom->male_students_count }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge text-bg-danger">{{ $classroom->female_students_count }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge text-bg-success">{{ $classroom->active_students_count }}</span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('admin.students.index', ['classroom_id' => $classroom->id]) }}" class="btn btn-sm btn-outline-info" title="Lihat Siswa Kelas Ini"><i class="bi bi-people"></i></a>
                                            <button type="button"
                                                class="btn btn-sm btn-outline-warning"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editClassroomModal"
                                                data-action="{{ route('admin.classrooms.update', $classroom) }}"
                                                data-academic-year-id="{{ $classroom->academic_year_id }}"
                                                data-grade-level="{{ $classroom->grade_level }}"
                                                data-name="{{ $classroom->name }}"
                                                data-homeroom-id="{{ $classroom->homeroom_teacher_id ?? '' }}"
                                                title="Edit Kelas">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="{{ route('admin.classrooms.destroy', $classroom) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kelas ini beserta data siswa di dalamnya?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Kelas"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data kelas.</td></tr>
                                @endforelse
                            </tbody>
                            @if ($totals['classrooms'] > 0)
                                <tfoot class="fw-bold">
                                    <tr>
                                        <td colspan="5">Total Keseluruhan ({{ $totals['classrooms'] }} Kelas)</td>
                                        <td class="text-center"><span class="badge text-bg-primary">{{ $totals['male'] }}</span></td>
                                        <td class="text-center"><span class="badge text-bg-danger">{{ $totals['female'] }}</span></td>
                                        <td class="text-center"><span class="badge text-bg-success">{{ $totals['total'] }}</span></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
                @if ($classrooms->hasPages())
                    <div class="card-footer">{{ $classrooms->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Reusable Edit Classroom Modal --}}
    <div class="modal fade" id="editClassroomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editClassroomForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <input type="hidden" name="academic_year_id" id="editClassroomYearId">
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Kelas / Rombel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-5">
                            <label class="form-label fw-semibold">Tingkat <span class="text-danger">*</span></label>
                            <input type="text" name="grade_level" id="editClassroomGrade" class="form-control" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label fw-semibold">Nama Rombel <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editClassroomName" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Wali Kelas</label>
                        <select name="homeroom_teacher_id" id="editClassroomHomeroom" class="form-select">
                            <option value="">— Belum Ditunjuk —</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModal = document.getElementById('editClassroomModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editClassroomForm').action = btn.dataset.action;
        document.getElementById('editClassroomYearId').value = btn.dataset.academicYearId || '';
        document.getElementById('editClassroomGrade').value = btn.dataset.gradeLevel || '';
        document.getElementById('editClassroomName').value = btn.dataset.name || '';
        document.getElementById('editClassroomHomeroom').value = btn.dataset.homeroomId || '';
    });
});
</script>
@stop
