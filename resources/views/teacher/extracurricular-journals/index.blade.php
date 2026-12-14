@extends('adminlte::page')

@section('title', 'Jurnal Ekstrakurikuler')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Jurnal Kegiatan Ekstrakurikuler</h1>
            <small class="text-muted">Catat materi latihan, kehadiran anggota lintas kelas, evaluasi, serta dokumentasi foto kegiatan ekskul.</small>
        </div>
        @if ($extracurriculars->isNotEmpty())
            <a href="{{ route('guru.extracurricular-journals.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Isi Jurnal Ekskul
            </a>
        @endif
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @if ($extracurriculars->isNotEmpty())
        <div class="row g-3 mb-3">
            @foreach ($extracurriculars as $ekskul)
                <div class="col-md-6 col-xl-3">
                    <div class="card card-outline card-info shadow-sm h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="badge {{ $ekskul->category->badgeClass() }}">{{ $ekskul->category->label() }}</span>
                                <span class="badge badge-neutral">{{ $ekskul->active_members_count }} Anggota</span>
                            </div>
                            <h5 class="fw-bold mb-1">{{ $ekskul->name }}</h5>
                            <div class="small text-muted mb-1"><i class="bi bi-calendar-event me-1"></i>{{ $ekskul->schedule_summary }}</div>
                            <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $ekskul->location ?: '-' }}</div>
                        </div>
                        <div class="card-footer d-flex gap-1">
                            <a href="{{ route('guru.extracurricular-journals.create', ['extracurricular_id' => $ekskul->id]) }}" class="btn btn-sm btn-primary flex-fill">
                                <i class="bi bi-journal-plus me-1"></i> Isi Jurnal
                            </a>
                            <a href="{{ route('reports.extracurricular', ['extracurricular_id' => $ekskul->id, 'type' => 'journal', 'format' => 'pdf']) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Cetak PDF Jurnal">
                                <i class="bi bi-file-pdf"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="alert alert-info mb-3">
            <i class="bi bi-info-circle me-2"></i>
            Anda belum ditugaskan sebagai pembina ekstrakurikuler pada tahun ajaran aktif. Hubungi Admin / Kurikulum jika Anda bertugas sebagai pembina ekskul.
        </div>
    @endif

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-6 col-md-3">
                    <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="extracurricular_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Ekstrakurikuler</option>
                        @foreach ($extracurriculars as $ekskul)
                            <option value="{{ $ekskul->id }}" @selected($extracurricularId === $ekskul->id)>{{ $ekskul->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('guru.extracurricular-journals.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="ekskul-journals">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="ekskul-journals">0</strong> jurnal dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="ekskul-journals">
                    <i class="bi bi-x-lg me-1"></i> Batal Pilih
                </button>
            </div>
            <form action="{{ route('guru.extracurricular-journals.bulk-action') }}" method="POST" data-bulk-form="ekskul-journals" class="d-flex flex-wrap gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="ekskul-journals" data-bulk-action="submit" data-bulk-confirm="Kirim jurnal Draft/Revisi dari :count item terpilih ke Kepala Sekolah?">
                    <i class="bi bi-send-check me-1"></i> Kirim ke Kepsek
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="ekskul-journals" data-bulk-action="delete" data-bulk-confirm="Hapus :count jurnal ekstrakurikuler terpilih?">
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
                                <input type="checkbox" class="form-check-input" data-bulk-all="ekskul-journals" title="Pilih semua">
                            </th>
                            <th>Tanggal &amp; Waktu</th>
                            <th>Ekstrakurikuler</th>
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
                                    @if ($journal->status->value !== 'verified')
                                        <input type="checkbox" class="form-check-input" data-bulk-item="ekskul-journals" value="{{ $journal->id }}">
                                    @else
                                        <i class="bi bi-lock-fill text-muted small" title="Sudah ACC"></i>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $journal->date->format('d/m/Y') }}</div>
                                    <small class="text-muted">
                                        {{ $journal->time_range }}
                                        @if ($journal->meeting_number) • Pert. {{ $journal->meeting_number }} @endif
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge-rombel">{{ $journal->extracurricular?->name }}</span>
                                    @if ($journal->location)
                                        <div class="small text-muted mt-1">{{ $journal->location }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold small">{{ Str::limit($journal->topic, 55) }}</div>
                                    @if ($journal->principal_note)
                                        <small class="text-danger"><i class="bi bi-chat-left-quote me-1"></i>{{ Str::limit($journal->principal_note, 60) }}</small>
                                    @endif
                                </td>
                                <td class="small text-nowrap">
                                    <span class="badge text-bg-success">H:{{ $sum['hadir'] }}</span>
                                    <span class="badge text-bg-info">S:{{ $sum['sakit'] }}</span>
                                    <span class="badge text-bg-warning">I:{{ $sum['izin'] }}</span>
                                    <span class="badge text-bg-danger">A:{{ $sum['alpa'] }}</span>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $sum['percentage'] }}% hadir</div>
                                </td>
                                <td><span class="badge {{ $journal->status->badgeClass() }}">{{ $journal->status->label() }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('guru.extracurricular-journals.show', $journal) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                    @can('update', $journal)
                                        <a href="{{ route('guru.extracurricular-journals.edit', $journal) }}" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('delete', $journal)
                                        <form action="{{ route('guru.extracurricular-journals.destroy', $journal) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus jurnal ekstrakurikuler ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada jurnal ekstrakurikuler pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($journals->hasPages())
            <div class="card-footer">{{ $journals->links() }}</div>
        @endif
    </div>
@stop
