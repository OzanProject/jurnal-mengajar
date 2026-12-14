@extends('adminlte::page')

@section('title', 'Isi Jurnal Ekstrakurikuler')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Isi Jurnal Kegiatan Ekstrakurikuler</h1>
            <small class="text-muted">Catat latihan, kehadiran anggota, evaluasi, tindak lanjut, dan dokumentasi foto.</small>
        </div>
        <a href="{{ route('guru.extracurricular-journals.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <form action="{{ route('guru.extracurricular-journals.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row g-3 align-items-start">
            <div class="col-lg-7">
                <div class="card card-outline card-primary shadow-sm">
                    <div class="card-header"><h3 class="card-title"><i class="bi bi-trophy me-1"></i> Identitas &amp; Catatan Latihan</h3></div>
                    <div class="card-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Ekstrakurikuler Binaan <span class="text-danger">*</span></label>
                                @if ($extracurriculars->count() === 1)
                                    <input type="hidden" name="extracurricular_id" value="{{ $selectedEkskul->id }}">
                                    <div class="form-control bg-body-tertiary fw-semibold d-flex justify-content-between align-items-center">
                                        <span>{{ $selectedEkskul->name }} ({{ $selectedEkskul->category->label() }})</span>
                                        <span class="badge text-bg-primary"><i class="bi bi-lock-fill me-1"></i>Terkunci</span>
                                    </div>
                                @else
                                    <select name="extracurricular_id" id="ekskulSelect" class="form-select" required>
                                        @foreach ($extracurriculars as $ekskul)
                                            <option value="{{ $ekskul->id }}" @selected((int) old('extracurricular_id', $selectedEkskul->id) === $ekskul->id)>
                                                {{ $ekskul->name }} ({{ $ekskul->category->label() }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Lokasi Latihan</label>
                                <input type="text" name="location" id="ekskulLocation" class="form-control" value="{{ old('location', $selectedEkskul->location) }}" placeholder="Lapangan Utama / UKS / Aula">
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="date" class="form-control" value="{{ old('date', now()->toDateString()) }}" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Minggu Ke-</label>
                                <input type="number" name="week_number" min="1" max="53" class="form-control" value="{{ old('week_number', $suggestedWeekNumber) }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Pertemuan Ke-</label>
                                <input type="number" name="meeting_number" id="ekskulMeetingInput" min="1" max="200" class="form-control" value="{{ old('meeting_number', $suggestedMeetingNumber) }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Mulai <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" id="ekskulStartTime" class="form-control" value="{{ old('start_time', $selectedEkskul->start_time ? substr((string) $selectedEkskul->start_time, 0, 5) : '14:30') }}" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Selesai <span class="text-danger">*</span></label>
                                <input type="time" name="end_time" id="ekskulEndTime" class="form-control" value="{{ old('end_time', $selectedEkskul->end_time ? substr((string) $selectedEkskul->end_time, 0, 5) : '16:30') }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Materi / Topik Latihan <span class="text-danger">*</span></label>
                            <input type="text" name="topic" class="form-control" placeholder="Contoh: PBB Dasar & Formasi Pengibaran / PPGD Luka Ringan / Passing & Taktik" value="{{ old('topic') }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Target Keterampilan / Tujuan Latihan</label>
                            <textarea name="learning_objective" rows="2" class="form-control" placeholder="Kompetensi atau keterampilan yang ditargetkan pada pertemuan ini...">{{ old('learning_objective') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Alur Kegiatan Latihan <span class="text-danger">*</span></label>
                            <textarea name="activities" rows="3" class="form-control" placeholder="Pembukaan/pemanasan, kegiatan inti latihan, dan evaluasi/penutup..." required>{{ old('activities') }}</textarea>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Evaluasi &amp; Capaian Peserta</label>
                                <textarea name="evaluation" rows="2" class="form-control" placeholder="Antusiasme peserta, hasil praktik, penilaian keterampilan...">{{ old('evaluation') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Kendala / Catatan Prestasi</label>
                                <textarea name="notes" rows="2" class="form-control" placeholder="Kendala sarana/cuaca atau catatan prestasi peserta...">{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tindak Lanjut Pertemuan Berikutnya</label>
                            <textarea name="follow_up" rows="2" class="form-control" placeholder="Rencana materi lanjutan atau persiapan lomba/upacara...">{{ old('follow_up') }}</textarea>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Foto Dokumentasi Kegiatan (Opsional)</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                            <small class="text-muted">Otomatis dikompresi oleh sistem. Berguna untuk bukti fisik SPJ BOS &amp; Akreditasi.</small>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-outline-secondary">
                            <i class="bi bi-file-earmark me-1"></i> Simpan Draft
                        </button>
                        <button type="submit" name="submit_mode" value="submit" class="btn btn-primary">
                            <i class="bi bi-send-check me-1"></i> Kirim ke Kepala Sekolah
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-outline card-success shadow-sm sticky-top" style="top: 1rem;">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-1">
                        <h3 class="card-title mb-0"><i class="bi bi-people me-1"></i> Presensi Anggota Ekskul</h3>
                        <span class="badge text-bg-success ms-auto" id="memberCountBadge">{{ $members->count() }} Anggota</span>
                    </div>
                    <div class="card-body py-2 border-bottom small text-muted">
                        Default semua anggota <strong>Hadir (H)</strong>. Ubah hanya untuk anggota yang <strong>Sakit (S)</strong>, <strong>Izin (I)</strong>, atau <strong>Alpa (A)</strong>.
                    </div>
                    <div class="card-body p-0" style="max-height: 580px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Anggota &amp; Kelas</th>
                                    <th class="text-end" style="width: 170px;">Status</th>
                                </tr>
                            </thead>
                            <tbody id="ekskulRosterBody">
                                @forelse ($members as $member)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small">{{ $member->student?->name }}</div>
                                            <small class="text-muted">{{ $member->student?->classroom?->name ?? '-' }} • {{ $member->role_title }}</small>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm" role="group">
                                                @foreach (['H' => 'outline-success', 'S' => 'outline-info', 'I' => 'outline-warning', 'A' => 'outline-danger'] as $code => $btnClass)
                                                    <input type="radio" class="btn-check" name="attendance[{{ $member->student_id }}]" id="att_{{ $member->student_id }}_{{ $code }}" value="{{ $code }}" @checked(old("attendance.{$member->student_id}", 'H') === $code)>
                                                    <label class="btn btn-{{ $btnClass }}" for="att_{{ $member->student_id }}_{{ $code }}">{{ $code }}</label>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-muted py-4 small">Belum ada anggota terdaftar pada ekskul ini. Minta Admin menambahkan anggota terlebih dahulu.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ekskulSelect = document.getElementById('ekskulSelect');
    const rosterBody = document.getElementById('ekskulRosterBody');
    const countBadge = document.getElementById('memberCountBadge');
    const meetingInput = document.getElementById('ekskulMeetingInput');
    const startInput = document.getElementById('ekskulStartTime');
    const endInput = document.getElementById('ekskulEndTime');
    const locInput = document.getElementById('ekskulLocation');
    const rosterUrlTpl = @json(route('guru.extracurriculars.roster', ['extracurricular' => '__ID__']));

    function esc(text) {
        const d = document.createElement('div');
        d.textContent = text || '';
        return d.innerHTML;
    }

    if (ekskulSelect) {
        ekskulSelect.addEventListener('change', async function () {
            const url = rosterUrlTpl.replace('__ID__', ekskulSelect.value);
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (meetingInput && data.next_meeting) meetingInput.value = data.next_meeting;
                if (startInput && data.start_time) startInput.value = data.start_time;
                if (endInput && data.end_time) endInput.value = data.end_time;
                if (locInput) locInput.value = data.location || '';

                const members = data.members || [];
                if (countBadge) countBadge.textContent = members.length + ' Anggota';
                if (!rosterBody) return;

                if (members.length === 0) {
                    rosterBody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-4 small">Belum ada anggota terdaftar pada ekskul ini.</td></tr>';
                    return;
                }

                const statuses = [['H', 'outline-success'], ['S', 'outline-info'], ['I', 'outline-warning'], ['A', 'outline-danger']];
                rosterBody.innerHTML = members.map(function (m) {
                    const radios = statuses.map(function (pair) {
                        const checked = pair[0] === 'H' ? 'checked' : '';
                        const id = 'att_' + m.student_id + '_' + pair[0];
                        return '<input type="radio" class="btn-check" name="attendance[' + m.student_id + ']" id="' + id + '" value="' + pair[0] + '" ' + checked + '>'
                            + '<label class="btn btn-' + pair[1] + '" for="' + id + '">' + pair[0] + '</label>';
                    }).join('');
                    return '<tr><td><div class="fw-semibold small">' + esc(m.name) + '</div><small class="text-muted">' + esc(m.classroom_name) + ' • ' + esc(m.role_title) + '</small></td>'
                        + '<td class="text-end"><div class="btn-group btn-group-sm" role="group">' + radios + '</div></td></tr>';
                }).join('');
            } catch (e) {
                // Keep existing state on network error
            }
        });
    }
});
</script>
@stop
