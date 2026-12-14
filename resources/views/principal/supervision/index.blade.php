@extends('adminlte::page')

@section('title', 'Supervisi Jurnal KBM')

@section('content_header')
    <h1 class="h4 mb-0 fw-semibold">Supervisi & Verifikasi Jurnal Guru</h1>
@stop

@section('content')
    @include('partials.alerts')

    <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Kelas</label>
                    <select name="classroom_id" class="form-select form-select-sm">
                        <option value="">Semua Kelas</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($classroomId === $classroom->id)>{{ $classroom->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Mata Pelajaran</label>
                    <select name="subject_id" class="form-select form-select-sm">
                        <option value="">Semua Mapel</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected($subjectId === $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Guru</label>
                    <select name="teacher_id" class="form-select form-select-sm">
                        <option value="">Semua Guru</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected($teacherId === $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan Filter</button>
                    <a href="{{ route('kepsek.supervision.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-outline card-success shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h3 class="card-title">Daftar Jurnal Mengajar</h3>
            <small class="text-muted ms-auto">Centang jurnal berstatus <strong>Terkirim</strong> untuk ACC atau Minta Revisi secara massal.</small>
        </div>
        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="supervision">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="supervision">0</strong> jurnal dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="supervision"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form action="{{ route('kepsek.supervision.bulk-verify') }}" method="POST" data-bulk-form="supervision" data-bulk-field="journal_ids[]" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="supervision" data-bulk-confirm="Verifikasi (ACC) :count jurnal terpilih?">
                        <i class="bi bi-check2-all me-1"></i> Verifikasi Massal (ACC)
                    </button>
                </form>
                <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#bulkRevisionModal">
                    <i class="bi bi-arrow-return-left me-1"></i> Minta Revisi Massal
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="border-bottom">
                        <tr>
                            <th style="width: 38px;" class="text-center">
                                <input type="checkbox" class="form-check-input" id="checkAllSubmitted" data-bulk-all="supervision" title="Pilih semua jurnal Terkirim">
                            </th>
                            <th>Tanggal & Jam</th>
                            <th>Guru</th>
                            <th>Kelas & Mapel</th>
                            <th>Materi Pokok</th>
                            <th>Presensi</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($journals as $journal)
                            @php $sum = $journal->attendanceSummary(); @endphp
                            <tr>
                                <td class="text-center">
                                    @if ($journal->status->value === 'submitted')
                                        <input type="checkbox" value="{{ $journal->id }}" class="form-check-input submitted-checkbox" data-bulk-item="supervision">
                                    @endif
                                </td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold">{{ $journal->date->format('d/m/Y') }}</div>
                                        <small class="text-muted">{{ $journal->period_range }}</small>
                                    </td>
                                    <td class="fw-semibold">{{ $journal->teacher?->name }}</td>
                                    <td>
                                        <span class="badge badge-rombel">{{ $journal->classroom?->name }}</span>
                                        <div class="small mt-1">{{ $journal->subject?->name }}</div>
                                    </td>
                                    <td class="small">{{ Str::limit($journal->topic, 50) }}</td>
                                    <td class="small text-nowrap">
                                        <span class="badge text-bg-success">H:{{ $sum['hadir'] }}</span>
                                        <span class="badge text-bg-info">S:{{ $sum['sakit'] }}</span>
                                        <span class="badge text-bg-warning">I:{{ $sum['izin'] }}</span>
                                        <span class="badge text-bg-danger">A:{{ $sum['alpa'] }}</span>
                                    </td>
                                    <td><span class="badge {{ $journal->status->badgeClass() }}">{{ $journal->status->label() }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('kepsek.supervision.show', $journal) }}" class="btn btn-sm btn-primary">
                                            <i class="bi bi-search me-1"></i> Inspeksi
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data jurnal sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @if ($journals->hasPages())
            <div class="card-footer">{{ $journals->links() }}</div>
        @endif
    </div>

    {{-- Bulk Revision Modal --}}
    <div class="modal fade" id="bulkRevisionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('kepsek.supervision.bulk-revision') }}" method="POST" data-bulk-form="supervision" data-bulk-field="journal_ids[]" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-arrow-return-left me-2 text-warning"></i>Minta Revisi Massal (<span data-bulk-count="supervision">0</span> Jurnal)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Catatan Revisi untuk Guru <span class="text-danger">*</span></label>
                        <textarea name="principal_note" rows="3" class="form-control" placeholder="Tuliskan bagian yang perlu dilengkapi atau diperbaiki oleh guru..." required minlength="5" maxlength="1000"></textarea>
                        <small class="text-muted">Catatan ini akan dikirim ke semua jurnal berstatus Terkirim yang Anda pilih beserta notifikasi WhatsApp jika aktif.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-send me-1"></i> Kirim Permintaan Revisi</button>
                </div>
            </form>
        </div>
    </div>
@stop
