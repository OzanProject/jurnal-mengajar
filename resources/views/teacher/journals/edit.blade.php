@extends('adminlte::page')

@section('title', 'Edit Jurnal Mengajar')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Edit Jurnal Mengajar</h1>
            <small class="text-muted">{{ $journal->date->translatedFormat('l, d F Y') }} • {{ $journal->classroom?->name }} — {{ $journal->subject?->name }}</small>
        </div>
        <a href="{{ route('guru.journals.show', $journal) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @if ($journal->principal_note)
        <div class="alert alert-danger shadow-sm">
            <div class="fw-bold"><i class="bi bi-chat-left-quote-fill me-1"></i> Catatan Supervisi / Revisi Kepala Sekolah:</div>
            <div class="mt-1">{{ $journal->principal_note }}</div>
        </div>
    @endif

    <form action="{{ route('guru.journals.update', $journal) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card card-outline card-warning shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Perbarui Data KBM</h3>
                        <span class="badge {{ $journal->status->badgeClass() }} ms-auto">{{ $journal->status->label() }}</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-semibold">Minggu Ke-</label>
                                <input type="number" name="week_number" min="1" max="53" class="form-control" value="{{ old('week_number', $journal->week_number) }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-semibold">Pertemuan Ke-</label>
                                <input type="number" name="meeting_number" min="1" max="200" class="form-control" value="{{ old('meeting_number', $journal->meeting_number) }}">
                            </div>
                            @php
                                $editStartPeriod = max(1, (int) old('start_period', $journal->start_period));
                                $editEndPeriod = max($editStartPeriod, (int) old('end_period', $journal->end_period));
                            @endphp
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-semibold">Jam Mulai</label>
                                <input type="number" name="start_period" id="editStartPeriodInput" min="1" max="20" class="form-control" value="{{ $editStartPeriod }}" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fw-semibold">Jam Selesai</label>
                                <input type="number" name="end_period" id="editEndPeriodInput" min="{{ $editStartPeriod }}" max="20" class="form-control" value="{{ $editEndPeriod }}" required>
                            </div>
                            <div class="col-12">
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i>
                                    Rentang jam: <strong id="editPeriodRangeSummary">Jam ke-{{ $editStartPeriod }}{{ $editEndPeriod > $editStartPeriod ? ' s/d '.$editEndPeriod : '' }} ({{ $editEndPeriod - $editStartPeriod + 1 }} JP)</strong>
                                    — isi <em>Jam Selesai</em> dengan nomor jam pelajaran terakhir.
                                </small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Target Belajar (KD / TP / ATP)</label>
                            <textarea name="learning_objective" rows="2" class="form-control">{{ old('learning_objective', $journal->learning_objective) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Materi Pokok / Topik Bahasan <span class="text-danger">*</span></label>
                            <input type="text" name="topic" class="form-control" value="{{ old('topic', $journal->topic) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kegiatan Pembelajaran (Pendahuluan, Inti, Penutup) <span class="text-danger">*</span></label>
                            <textarea name="learning_activities" rows="4" class="form-control" required>{{ old('learning_activities', $journal->learning_activities) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Evaluasi, Respons Siswa & Penilaian / Tugas / PR</label>
                            <textarea name="evaluation" rows="2" class="form-control">{{ old('evaluation', $journal->evaluation) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kendala / Kejadian Selama KBM</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $journal->notes) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Refleksi & Tindak Lanjut Pertemuan Berikutnya</label>
                            <textarea name="follow_up" rows="2" class="form-control">{{ old('follow_up', $journal->follow_up) }}</textarea>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Ganti Foto Dokumentasi (Opsional, maks 2MB)</label>
                            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                            @if ($journal->photo_path)
                                <div class="mt-2">
                                    <img src="{{ asset('storage/'.$journal->photo_path) }}" alt="Foto KBM" class="img-thumbnail" style="max-height: 150px;">
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-outline card-success shadow-sm">
                    <div class="card-header"><h3 class="card-title">Presensi Pengecualian (S/I/A)</h3></div>
                    <div class="card-body p-2" style="max-height: 520px; overflow-y: auto;">
                        @foreach ($students as $student)
                            @php $current = old("attendances.{$student->id}", $attendanceMap[$student->id] ?? 'H'); @endphp
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2 px-1">
                                <div class="me-2">
                                    <div class="fw-semibold small">{{ $student->name }}</div>
                                    <small class="text-muted font-monospace">{{ $student->nisn }}</small>
                                </div>
                                <div class="btn-group btn-group-sm" role="group">
                                    @foreach (['H' => 'outline-success', 'S' => 'outline-info', 'I' => 'outline-warning', 'A' => 'outline-danger'] as $code => $btnClass)
                                        <input type="radio" class="btn-check"
                                            name="attendances[{{ $student->id }}]"
                                            id="edit_att_{{ $student->id }}_{{ $code }}"
                                            value="{{ $code }}"
                                            @checked($current === $code)>
                                        <label class="btn btn-{{ $btnClass }} fw-bold px-2" for="edit_att_{{ $student->id }}_{{ $code }}">{{ $code }}</label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="card-footer d-grid gap-2">
                        <button type="submit" name="submit_action" value="submitted" class="btn btn-success btn-lg fw-semibold">
                            <i class="bi bi-send-check me-1"></i> Simpan & Kirim ke Kepsek
                        </button>
                        <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">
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
    const startInput = document.getElementById('editStartPeriodInput');
    const endInput = document.getElementById('editEndPeriodInput');
    const summaryEl = document.getElementById('editPeriodRangeSummary');

    function syncEditPeriods(clampEnd = true) {
        if (!startInput || !endInput) return;

        let startVal = parseInt(startInput.value, 10);
        if (Number.isNaN(startVal) || startVal < 1) startVal = 1;
        endInput.min = String(startVal);

        let endVal = parseInt(endInput.value, 10);
        if (clampEnd && (Number.isNaN(endVal) || endVal < startVal)) {
            endVal = startVal;
            endInput.value = String(endVal);
        }

        if (summaryEl && !Number.isNaN(endVal) && endVal >= startVal) {
            const jp = endVal - startVal + 1;
            const rangeText = endVal > startVal ? `Jam ke-${startVal} s/d ${endVal}` : `Jam ke-${startVal}`;
            summaryEl.textContent = `${rangeText} (${jp} JP)`;
        }
    }

    if (startInput && endInput) {
        startInput.addEventListener('input', () => syncEditPeriods(true));
        startInput.addEventListener('change', () => syncEditPeriods(true));
        endInput.addEventListener('change', () => syncEditPeriods(true));
        endInput.addEventListener('input', () => syncEditPeriods(false));
        syncEditPeriods(true);
    }
});
</script>
@stop
