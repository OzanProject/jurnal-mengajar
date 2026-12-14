@extends('adminlte::page')

@section('title', 'Edit Jurnal Ekstrakurikuler')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Edit Jurnal Ekstrakurikuler</h1>
            <small class="text-muted">{{ $journal->extracurricular?->name }} • {{ $journal->date->translatedFormat('l, d F Y') }}</small>
        </div>
        <a href="{{ route('guru.extracurricular-journals.show', $journal) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @if ($journal->principal_note)
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i> Catatan Revisi Kepala Sekolah:</div>
            <div>{{ $journal->principal_note }}</div>
        </div>
    @endif

    <form action="{{ route('guru.extracurricular-journals.update', $journal) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3 align-items-start">
            <div class="col-lg-7">
                <div class="card card-outline card-warning shadow-sm">
                    <div class="card-header"><h3 class="card-title"><i class="bi bi-pencil-square me-1"></i> Perbarui Data Latihan</h3></div>
                    <div class="card-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="date" class="form-control" value="{{ old('date', $journal->date->toDateString()) }}" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Minggu Ke-</label>
                                <input type="number" name="week_number" min="1" max="53" class="form-control" value="{{ old('week_number', $journal->week_number) }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Pertemuan Ke-</label>
                                <input type="number" name="meeting_number" min="1" max="200" class="form-control" value="{{ old('meeting_number', $journal->meeting_number) }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Mulai <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" class="form-control" value="{{ old('start_time', substr((string) $journal->start_time, 0, 5)) }}" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label fw-semibold">Selesai <span class="text-danger">*</span></label>
                                <input type="time" name="end_time" class="form-control" value="{{ old('end_time', substr((string) $journal->end_time, 0, 5)) }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lokasi Latihan</label>
                            <input type="text" name="location" class="form-control" value="{{ old('location', $journal->location) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Materi / Topik Latihan <span class="text-danger">*</span></label>
                            <input type="text" name="topic" class="form-control" value="{{ old('topic', $journal->topic) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Target Keterampilan / Tujuan Latihan</label>
                            <textarea name="learning_objective" rows="2" class="form-control">{{ old('learning_objective', $journal->learning_objective) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Alur Kegiatan Latihan <span class="text-danger">*</span></label>
                            <textarea name="activities" rows="3" class="form-control" required>{{ old('activities', $journal->activities) }}</textarea>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Evaluasi &amp; Capaian Peserta</label>
                                <textarea name="evaluation" rows="2" class="form-control">{{ old('evaluation', $journal->evaluation) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Kendala / Catatan Prestasi</label>
                                <textarea name="notes" rows="2" class="form-control">{{ old('notes', $journal->notes) }}</textarea>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tindak Lanjut Pertemuan Berikutnya</label>
                            <textarea name="follow_up" rows="2" class="form-control">{{ old('follow_up', $journal->follow_up) }}</textarea>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Ganti Foto Dokumentasi (Opsional)</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                            @if ($journal->photo_url)
                                <div class="mt-2">
                                    <img src="{{ $journal->photo_url }}" alt="Foto Kegiatan" class="img-thumbnail" style="max-height: 120px;">
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-outline-secondary">
                            <i class="bi bi-file-earmark me-1"></i> Simpan Draft
                        </button>
                        <button type="submit" name="submit_mode" value="submit" class="btn btn-primary">
                            <i class="bi bi-send-check me-1"></i> Simpan &amp; Kirim ke Kepsek
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-outline card-success shadow-sm sticky-top" style="top: 1rem;">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="bi bi-people me-1"></i> Presensi Anggota Ekskul</h3>
                        <span class="badge text-bg-success ms-auto">{{ $members->count() }} Anggota</span>
                    </div>
                    <div class="card-body p-0" style="max-height: 580px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Anggota &amp; Kelas</th>
                                    <th class="text-end" style="width: 170px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($members as $member)
                                    @php $currentStatus = old("attendance.{$member->student_id}", $attendanceMap[$member->student_id] ?? 'H'); @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small">{{ $member->student?->name }}</div>
                                            <small class="text-muted">{{ $member->student?->classroom?->name ?? '-' }} • {{ $member->role_title }}</small>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm" role="group">
                                                @foreach (['H' => 'outline-success', 'S' => 'outline-info', 'I' => 'outline-warning', 'A' => 'outline-danger'] as $code => $btnClass)
                                                    <input type="radio" class="btn-check" name="attendance[{{ $member->student_id }}]" id="edit_att_{{ $member->student_id }}_{{ $code }}" value="{{ $code }}" @checked($currentStatus === $code)>
                                                    <label class="btn btn-{{ $btnClass }}" for="edit_att_{{ $member->student_id }}_{{ $code }}">{{ $code }}</label>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-muted py-4 small">Belum ada anggota terdaftar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop
