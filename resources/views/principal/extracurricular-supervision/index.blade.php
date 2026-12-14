@extends('adminlte::page')

@section('title', 'Supervisi Jurnal Ekstrakurikuler')

@section('content_header')
    <h1 class="h4 mb-0 fw-semibold">Supervisi &amp; Verifikasi Jurnal Ekstrakurikuler</h1>
@stop

@section('content')
    @include('partials.alerts')

    <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">Ekstrakurikuler</label>
                    <select name="extracurricular_id" class="form-select form-select-sm">
                        <option value="">Semua Ekstrakurikuler</option>
                        @foreach ($extracurriculars as $ekskul)
                            <option value="{{ $ekskul->id }}" @selected($extracurricularId === $ekskul->id)>{{ $ekskul->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">Pembina</label>
                    <select name="coach_id" class="form-select form-select-sm">
                        <option value="">Semua Pembina</option>
                        @foreach ($coaches as $coach)
                            <option value="{{ $coach->id }}" @selected($coachId === $coach->id)>{{ $coach->name }}</option>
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
                    <a href="{{ route('kepsek.extracurricular-supervision.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-outline card-success shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h3 class="card-title mb-0">Daftar Jurnal Ekstrakurikuler</h3>
            <small class="text-muted ms-auto">Centang jurnal berstatus <strong>Terkirim</strong> untuk ACC atau Minta Revisi massal.</small>
        </div>

        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="ekskul-supervision">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="ekskul-supervision">0</strong> jurnal dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="ekskul-supervision">
                    <i class="bi bi-x-lg me-1"></i> Batal Pilih
                </button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form action="{{ route('kepsek.extracurricular-supervision.bulk-verify') }}" method="POST" data-bulk-form="ekskul-supervision" data-bulk-field="journal_ids[]" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="ekskul-supervision" data-bulk-confirm="Verifikasi (ACC) :count jurnal ekstrakurikuler terpilih?">
                        <i class="bi bi-check2-all me-1"></i> Verifikasi Massal (ACC)
                    </button>
                </form>
                <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#bulkEkskulRevisionModal">
                    <i class="bi bi-arrow-return-left me-1"></i> Minta Revisi Massal
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 38px;" class="text-center">
                                <input type="checkbox" class="form-check-input" data-bulk-all="ekskul-supervision" title="Pilih semua jurnal Terkirim">
                            </th>
                            <th>Tanggal &amp; Waktu</th>
                            <th>Ekstrakurikuler</th>
                            <th>Pembina</th>
                            <th>Materi Latihan</th>
                            <th>Kehadiran</th>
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
                                        <input type="checkbox" class="form-check-input" data-bulk-item="ekskul-supervision" value="{{ $journal->id }}">
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $journal->date->format('d/m/Y') }}</div>
                                    <small class="text-muted">{{ $journal->time_range }} • Pert. {{ $journal->meeting_number ?? '-' }}</small>
                                </td>
                                <td>
                                    <span class="badge badge-rombel">{{ $journal->extracurricular?->name }}</span>
                                    <div class="small text-muted mt-1">{{ $journal->location ?: '-' }}</div>
                                </td>
                                <td class="fw-semibold small">{{ $journal->coach?->name }}</td>
                                <td class="small">{{ Str::limit($journal->topic, 50) }}</td>
                                <td class="small text-nowrap">
                                    <span class="badge text-bg-success">H:{{ $sum['hadir'] }}</span>
                                    <span class="badge text-bg-info">S:{{ $sum['sakit'] }}</span>
                                    <span class="badge text-bg-warning">I:{{ $sum['izin'] }}</span>
                                    <span class="badge text-bg-danger">A:{{ $sum['alpa'] }}</span>
                                </td>
                                <td><span class="badge {{ $journal->status->badgeClass() }}">{{ $journal->status->label() }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('kepsek.extracurricular-supervision.show', $journal) }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-search me-1"></i> Inspeksi
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada jurnal ekstrakurikuler sesuai filter.</td></tr>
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
    <div class="modal fade" id="bulkEkskulRevisionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('kepsek.extracurricular-supervision.bulk-revision') }}" method="POST" data-bulk-form="ekskul-supervision" data-bulk-field="journal_ids[]" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-arrow-return-left me-2 text-warning"></i>Minta Revisi Massal (<span data-bulk-count="ekskul-supervision">0</span> Jurnal)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Catatan Revisi untuk Pembina <span class="text-danger">*</span></label>
                    <textarea name="principal_note" rows="3" class="form-control" placeholder="Tuliskan bagian yang perlu dilengkapi oleh pembina..." required minlength="5" maxlength="1000"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-send me-1"></i> Kirim Permintaan Revisi</button>
                </div>
            </form>
        </div>
    </div>
@stop
