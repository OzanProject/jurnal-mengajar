@extends('adminlte::page')

@section('title', 'Isi Jurnal Mengajar')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Formulir Jurnal Mengajar</h1>
            <small class="text-muted">
                <strong>{{ $setting->name }}</strong> • {{ $activeYear->display_label }} • {{ $schedule ? 'Terikat Jadwal Rutin' : 'Mode Guru Piket / Jam Pengganti' }}
            </small>
        </div>
        <a href="{{ route('guru.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <form action="{{ route('guru.journals.store') }}" method="POST" enctype="multipart/form-data" id="journalForm">
        @csrf

        <div class="row g-3">
            <div class="col-lg-7">
                {{-- 1. Identitas & Waktu --}}
                <div class="card card-outline card-primary shadow-sm mb-3">
                    <div class="card-header">
                        <h3 class="card-title"><i class="bi bi-calendar-event me-1"></i> 1. Identitas & Waktu KBM</h3>
                    </div>
                    <div class="card-body">
                        @if ($schedule)
                            <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                            <input type="hidden" name="classroom_id" id="classroomSelect" value="{{ $schedule->classroom_id }}">
                            <input type="hidden" name="subject_id" id="subjectSelect" value="{{ $schedule->subject_id }}">
                            <div class="bg-body-tertiary text-body border rounded p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <span class="badge badge-rombel me-1">{{ $schedule->classroom?->name }}</span>
                                    <strong>{{ $schedule->subject?->name }}</strong>
                                    <div class="small text-muted mt-1">{{ $setting->name }} — {{ $activeYear->display_label }}</div>
                                </div>
                                <span class="badge text-bg-primary">{{ $schedule->period_range }}</span>
                            </div>
                        @else
                            <input type="hidden" name="is_substitute" value="1">
                            @if ($todayAllSchedules->isNotEmpty())
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Menggantikan Jadwal Hari Ini (Opsional)</label>
                                    <select name="schedule_id" id="substituteScheduleSelect" class="form-select">
                                        <option value="">— Tidak terikat jadwal (Kelas Tambahan / Piket Murni) —</option>
                                        @foreach ($todayAllSchedules as $item)
                                            <option value="{{ $item->id }}"
                                                data-classroom="{{ $item->classroom_id }}"
                                                data-subject="{{ $item->subject_id }}"
                                                data-start="{{ $item->start_period }}"
                                                data-end="{{ $item->end_period }}">
                                                {{ $item->period_range }} | {{ $item->classroom?->name }} - {{ $item->subject?->name }} ({{ $item->teacher?->name }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Memilih jadwal di atas membuat jadwal tersebut tercatat terlaksana di dashboard Kepala Sekolah.</small>
                                </div>
                            @endif

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Kelas / Rombel <span class="text-danger">*</span></label>
                                    <select name="classroom_id" id="classroomSelect" class="form-select" required>
                                        <option value="">Pilih Kelas...</option>
                                        @foreach ($classrooms as $classroom)
                                            <option value="{{ $classroom->id }}" @selected(old('classroom_id') == $classroom->id)>{{ $classroom->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Mata Pelajaran <span class="text-danger">*</span></label>
                                    <select name="subject_id" id="subjectSelect" class="form-select" required>
                                        <option value="">Pilih Mata Pelajaran...</option>
                                        @foreach ($subjects as $subject)
                                            <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div class="row g-2">
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Hari / Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="date" class="form-control" value="{{ old('date', now()->toDateString()) }}" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Minggu Ke-</label>
                                <input type="number" name="week_number" min="1" max="53" class="form-control" value="{{ old('week_number', $suggestedWeekNumber) }}" placeholder="1">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Pertemuan Ke-</label>
                                <input type="number" name="meeting_number" id="meetingNumberInput" min="1" max="200" class="form-control" value="{{ old('meeting_number', $suggestedMeetingNumber) }}" placeholder="1">
                            </div>
                            @php
                                $defaultStartPeriod = max(1, (int) old('start_period', $schedule?->start_period ?? 1));
                                $defaultEndPeriod = max($defaultStartPeriod, (int) old('end_period', $schedule?->end_period ?? max($defaultStartPeriod, 2)));
                            @endphp
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                                <input type="number" name="start_period" id="startPeriodInput" min="1" max="20" class="form-control" value="{{ $defaultStartPeriod }}" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                                <input type="number" name="end_period" id="endPeriodInput" min="{{ $defaultStartPeriod }}" max="20" class="form-control" value="{{ $defaultEndPeriod }}" required>
                            </div>
                            <div class="col-12">
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i>
                                    Rentang jam terpilih: <strong id="periodRangeSummary">Jam ke-{{ $defaultStartPeriod }}{{ $defaultEndPeriod > $defaultStartPeriod ? ' s/d '.$defaultEndPeriod : '' }} ({{ $defaultEndPeriod - $defaultStartPeriod + 1 }} JP)</strong>
                                    — isi <em>Jam Selesai</em> dengan nomor jam pelajaran terakhir (bukan jumlah durasi).
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Target Belajar, Materi Pokok & Kegiatan --}}
                <div class="card card-outline card-info shadow-sm mb-3">
                    <div class="card-header">
                        <h3 class="card-title"><i class="bi bi-bullseye me-1"></i> 2. Target Belajar, Materi Pokok & Kegiatan KBM</h3>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Target Belajar (KD / TP / ATP)</label>
                            <textarea name="learning_objective" rows="2" class="form-control" placeholder="Contoh: Peserta didik mampu menganalisis dan menyelesaikan sistem persamaan linear dua variabel...">{{ old('learning_objective') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Materi Pokok / Topik Bahasan <span class="text-danger">*</span></label>
                            <input type="text" name="topic" class="form-control" placeholder="Topik atau bahasan utama yang disampaikan di kelas..." value="{{ old('topic') }}" required>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Kegiatan Pembelajaran (Pendahuluan, Inti, Penutup) <span class="text-danger">*</span></label>
                            <textarea name="learning_activities" rows="4" class="form-control" placeholder="Pendahuluan: Apersepsi & tujuan belajar&#10;Inti: Diskusi kelompok, praktik/latihan terbimbing&#10;Penutup: Kesimpulan & refleksi singkat" required>{{ old('learning_activities') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- 3. Evaluasi, Kendala, Tindak Lanjut & Dokumentasi --}}
                <div class="card card-outline card-warning shadow-sm">
                    <div class="card-header">
                        <h3 class="card-title"><i class="bi bi-clipboard2-pulse me-1"></i> 3. Evaluasi, Kendala, Tindak Lanjut & Bukti KBM</h3>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Evaluasi, Respons Siswa & Penilaian / Tugas / PR</label>
                            <textarea name="evaluation" rows="2" class="form-control" placeholder="Contoh: Siswa antusias berdiskusi; diberikan kuis 5 soal & PR halaman 42...">{{ old('evaluation') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kendala / Kejadian Selama KBM</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Contoh: LCD proyektor sempat bermasalah 10 menit / beberapa siswa belum membawa buku paket...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Refleksi & Tindak Lanjut Pertemuan Berikutnya</label>
                            <textarea name="follow_up" rows="2" class="form-control" placeholder="Contoh: Lanjutkan remedial bagi 3 siswa yang belum tuntas dan masuk ke materi grafik...">{{ old('follow_up') }}</textarea>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Foto Dokumentasi KBM (Opsional, maks 2MB)</label>
                            <input type="file" name="photo" id="photoInput" class="form-control" accept="image/jpeg,image/png,image/webp" capture="environment">
                            <small class="text-muted">Foto otomatis dikompresi saat disimpan agar hemat kuota & penyimpanan.</small>
                            <div id="photoPreviewWrap" class="mt-2 d-none">
                                <img id="photoPreview" src="#" alt="Preview Foto" class="img-thumbnail" style="max-height: 180px;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-outline card-success shadow-sm sticky-top" style="top: 1rem;">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-1">
                        <h3 class="card-title"><i class="bi bi-people-fill me-1"></i> 4. Kehadiran Siswa</h3>
                        <span class="badge text-bg-success" id="attendanceSummaryBadge">Hadir 100%</span>
                    </div>
                    <div class="card-body p-2">
                        <div class="bg-body-tertiary text-body border rounded py-2 px-3 small mb-2">
                            Default seluruh siswa adalah <strong>Hadir (H)</strong>. Klik hanya pada siswa yang <strong>Sakit (S)</strong>, <strong>Izin (I)</strong>, atau <strong>Alpa (A)</strong>.
                        </div>

                        <div id="studentListContainer" style="max-height: 520px; overflow-y: auto;">
                            @forelse ($students as $student)
                                <div class="d-flex justify-content-between align-items-center border-bottom py-2 px-1 student-row">
                                    <div class="me-2">
                                        <div class="fw-semibold small">{{ $student->name }}</div>
                                        <small class="text-muted font-monospace">{{ $student->nisn }}</small>
                                    </div>
                                    <div class="btn-group btn-group-sm" role="group">
                                        @foreach (['H' => 'outline-success', 'S' => 'outline-info', 'I' => 'outline-warning', 'A' => 'outline-danger'] as $code => $btnClass)
                                            <input type="radio" class="btn-check attendance-radio"
                                                name="attendances[{{ $student->id }}]"
                                                id="att_{{ $student->id }}_{{ $code }}"
                                                value="{{ $code }}"
                                                @checked(old("attendances.{$student->id}", 'H') === $code)>
                                            <label class="btn btn-{{ $btnClass }} fw-bold px-2" for="att_{{ $student->id }}_{{ $code }}">{{ $code }}</label>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-muted py-4 small" id="emptyStudentNotice">
                                    Pilih kelas terlebih dahulu untuk menampilkan daftar siswa.
                                </div>
                            @endforelse
                        </div>
                    </div>
                    <div class="card-footer d-grid gap-2">
                        <button type="submit" name="submit_action" value="submitted" class="btn btn-success btn-lg fw-semibold">
                            <i class="bi bi-send-check me-1"></i> Simpan & Kirim ke Kepsek
                        </button>
                        <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary fw-semibold">
                            <i class="bi bi-save me-1"></i> Simpan sebagai Draft
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const summaryBadge = document.getElementById('attendanceSummaryBadge');
    const studentContainer = document.getElementById('studentListContainer');
    const classroomSelect = document.getElementById('classroomSelect');
    const subjectSelect = document.getElementById('subjectSelect');
    const meetingInput = document.getElementById('meetingNumberInput');

    function updateAttendanceSummary() {
        const radios = document.querySelectorAll('.attendance-radio:checked');
        let h = 0, s = 0, i = 0, a = 0;
        radios.forEach(r => {
            if (r.value === 'H') h++;
            if (r.value === 'S') s++;
            if (r.value === 'I') i++;
            if (r.value === 'A') a++;
        });
        const total = h + s + i + a;
        const pct = total > 0 ? Math.round((h / total) * 1000) / 10 : 100;
        summaryBadge.textContent = `H:${h} (${pct}%) | S:${s} | I:${i} | A:${a}`;
    }

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('attendance-radio')) {
            updateAttendanceSummary();
        }
    });
    updateAttendanceSummary();

    const photoInput = document.getElementById('photoInput');
    if (photoInput) {
        photoInput.addEventListener('change', function () {
            const file = this.files[0];
            const wrap = document.getElementById('photoPreviewWrap');
            const img = document.getElementById('photoPreview');
            if (file) {
                img.src = URL.createObjectURL(file);
                wrap.classList.remove('d-none');
            } else {
                wrap.classList.add('d-none');
            }
        });
    }

    async function refreshSuggestedMeeting() {
        if (!classroomSelect || !subjectSelect || !meetingInput) return;
        const cId = classroomSelect.value;
        const sId = subjectSelect.value;
        if (!cId || !sId) return;

        try {
            const resp = await fetch(`{{ route('guru.journals.next-meeting') }}?classroom_id=${cId}&subject_id=${sId}`);
            const data = await resp.json();
            if (data.next_meeting) {
                meetingInput.value = data.next_meeting;
            }
        } catch (e) {}
    }

    async function loadStudentsForClassroom(classroomId) {
        if (!classroomId) {
            studentContainer.innerHTML = '<div class="text-center text-muted py-4 small">Pilih kelas terlebih dahulu untuk menampilkan daftar siswa.</div>';
            updateAttendanceSummary();
            return;
        }
        studentContainer.innerHTML = '<div class="text-center text-muted py-4 small">Memuat daftar siswa...</div>';
        const resp = await fetch(`{{ url('guru/classrooms') }}/${classroomId}/students`);
        const data = await resp.json();
        if (!data.students || data.students.length === 0) {
            studentContainer.innerHTML = '<div class="text-center text-muted py-4 small">Tidak ada siswa aktif di kelas ini.</div>';
            updateAttendanceSummary();
            return;
        }
        studentContainer.innerHTML = data.students.map(st => `
            <div class="d-flex justify-content-between align-items-center border-bottom py-2 px-1 student-row">
                <div class="me-2">
                    <div class="fw-semibold small">${st.name}</div>
                    <small class="text-muted font-monospace">${st.nisn}</small>
                </div>
                <div class="btn-group btn-group-sm" role="group">
                    <input type="radio" class="btn-check attendance-radio" name="attendances[${st.id}]" id="att_${st.id}_H" value="H" checked>
                    <label class="btn btn-outline-success fw-bold px-2" for="att_${st.id}_H">H</label>
                    <input type="radio" class="btn-check attendance-radio" name="attendances[${st.id}]" id="att_${st.id}_S" value="S">
                    <label class="btn btn-outline-info fw-bold px-2" for="att_${st.id}_S">S</label>
                    <input type="radio" class="btn-check attendance-radio" name="attendances[${st.id}]" id="att_${st.id}_I" value="I">
                    <label class="btn btn-outline-warning fw-bold px-2" for="att_${st.id}_I">I</label>
                    <input type="radio" class="btn-check attendance-radio" name="attendances[${st.id}]" id="att_${st.id}_A" value="A">
                    <label class="btn btn-outline-danger fw-bold px-2" for="att_${st.id}_A">A</label>
                </div>
            </div>
        `).join('');
        updateAttendanceSummary();
    }

    if (classroomSelect && classroomSelect.tagName === 'SELECT') {
        classroomSelect.addEventListener('change', function () {
            loadStudentsForClassroom(this.value);
            refreshSuggestedMeeting();
        });
    }

    if (subjectSelect && subjectSelect.tagName === 'SELECT') {
        subjectSelect.addEventListener('change', refreshSuggestedMeeting);
    }

    const startPeriodInput = document.getElementById('startPeriodInput');
    const endPeriodInput = document.getElementById('endPeriodInput');
    const periodRangeSummary = document.getElementById('periodRangeSummary');

    function syncPeriodInputs(clampEnd = true) {
        if (!startPeriodInput || !endPeriodInput) return;

        let startVal = parseInt(startPeriodInput.value, 10);
        if (Number.isNaN(startVal) || startVal < 1) {
            startVal = 1;
        }
        endPeriodInput.min = String(startVal);

        let endVal = parseInt(endPeriodInput.value, 10);
        if (clampEnd && (Number.isNaN(endVal) || endVal < startVal)) {
            endVal = startVal;
            endPeriodInput.value = String(endVal);
        }

        if (periodRangeSummary && !Number.isNaN(endVal) && endVal >= startVal) {
            const jp = endVal - startVal + 1;
            const rangeText = endVal > startVal ? `Jam ke-${startVal} s/d ${endVal}` : `Jam ke-${startVal}`;
            periodRangeSummary.textContent = `${rangeText} (${jp} JP)`;
        }
    }

    if (startPeriodInput && endPeriodInput) {
        startPeriodInput.addEventListener('input', () => syncPeriodInputs(true));
        startPeriodInput.addEventListener('change', () => syncPeriodInputs(true));
        endPeriodInput.addEventListener('change', () => syncPeriodInputs(true));
        endPeriodInput.addEventListener('input', () => syncPeriodInputs(false));
        syncPeriodInputs(true);
    }

    const subSelect = document.getElementById('substituteScheduleSelect');
    if (subSelect) {
        subSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.value) {
                classroomSelect.value = opt.dataset.classroom;
                subjectSelect.value = opt.dataset.subject;
                if (startPeriodInput) startPeriodInput.value = opt.dataset.start;
                if (endPeriodInput) endPeriodInput.value = Math.max(parseInt(opt.dataset.start, 10) || 1, parseInt(opt.dataset.end, 10) || 1);
                syncPeriodInputs(true);
                loadStudentsForClassroom(opt.dataset.classroom);
                refreshSuggestedMeeting();
            }
        });
    }
});
</script>
@stop
