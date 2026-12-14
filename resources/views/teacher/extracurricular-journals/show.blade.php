@extends('adminlte::page')

@section('title', 'Detail Jurnal Ekstrakurikuler')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Detail Jurnal Ekstrakurikuler</h1>
            <small class="text-muted">{{ $journal->extracurricular?->name }} • {{ $journal->date->translatedFormat('l, d F Y') }} ({{ $journal->time_range }} {{ config('app.timezone_label', 'WIB') }})</small>
        </div>
        <div class="d-flex gap-2">
            @can('update', $journal)
                <a href="{{ route('guru.extracurricular-journals.edit', $journal) }}" class="btn btn-sm btn-warning">
                    <i class="bi bi-pencil me-1"></i> Edit Jurnal
                </a>
            @endcan
            <a href="{{ route('guru.extracurricular-journals.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @if ($journal->status->value === 'verified')
        <div class="alert alert-success">
            <i class="bi bi-lock-fill me-2"></i>Jurnal ini telah <strong>Terverifikasi (ACC)</strong> oleh {{ $journal->verifier?->name }} pada {{ $journal->verified_at?->format('d/m/Y H:i') }} {{ config('app.timezone_label', 'WIB') }} dan terkunci.
        </div>
    @elseif ($journal->status->value === 'revision' && $journal->principal_note)
        <div class="alert alert-danger">
            <div class="fw-semibold"><i class="bi bi-exclamation-octagon me-1"></i> Memerlukan Revisi dari Kepala Sekolah:</div>
            <div>{{ $journal->principal_note }}</div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">{{ $journal->topic }}</h3>
                    <span class="badge {{ $journal->status->badgeClass() }} ms-auto">{{ $journal->status->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-4"><span class="text-muted">Ekstrakurikuler:</span> <strong>{{ $journal->extracurricular?->name }}</strong></div>
                        <div class="col-md-4"><span class="text-muted">Pembina:</span> <strong>{{ $journal->coach?->name }}</strong></div>
                        <div class="col-md-4"><span class="text-muted">Lokasi:</span> <strong>{{ $journal->location ?: '-' }}</strong></div>
                        <div class="col-md-4"><span class="text-muted">Pertemuan Ke-:</span> <strong>{{ $journal->meeting_number ?? '-' }}</strong></div>
                        <div class="col-md-4"><span class="text-muted">Minggu Ke-:</span> <strong>{{ $journal->week_number ?? '-' }}</strong></div>
                        <div class="col-md-4"><span class="text-muted">Waktu:</span> <strong>{{ $journal->time_range }} {{ config('app.timezone_label', 'WIB') }}</strong></div>
                    </div>

                    @if ($journal->learning_objective)
                        <div class="mb-3">
                            <div class="fw-semibold small text-muted">Target Keterampilan / Tujuan Latihan</div>
                            <div class="p-2 bg-body-tertiary rounded border">{{ $journal->learning_objective }}</div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <div class="fw-semibold small text-muted">Alur Kegiatan Latihan</div>
                        <div class="p-2 bg-body-tertiary rounded border" style="white-space: pre-line;">{{ $journal->activities }}</div>
                    </div>

                    @if ($journal->evaluation)
                        <div class="mb-3">
                            <div class="fw-semibold small text-muted">Evaluasi &amp; Capaian Peserta</div>
                            <div class="p-2 bg-body-tertiary rounded border">{{ $journal->evaluation }}</div>
                        </div>
                    @endif

                    @if ($journal->notes)
                        <div class="mb-3">
                            <div class="fw-semibold small text-muted">Kendala / Catatan Prestasi</div>
                            <div class="p-2 bg-body-tertiary rounded border">{{ $journal->notes }}</div>
                        </div>
                    @endif

                    @if ($journal->follow_up)
                        <div class="mb-0">
                            <div class="fw-semibold small text-muted">Tindak Lanjut Pertemuan Berikutnya</div>
                            <div class="p-2 bg-body-tertiary rounded border">{{ $journal->follow_up }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-outline card-success shadow-sm mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="bi bi-people me-1"></i> Rekap Kehadiran</h3>
                    <span class="badge text-bg-success ms-auto">{{ $summary['percentage'] }}% Hadir</span>
                </div>
                <div class="card-body">
                    <div class="row text-center g-2 mb-3">
                        <div class="col-3"><div class="p-2 rounded bg-success-subtle"><div class="fw-bold fs-5">{{ $summary['hadir'] }}</div><small>Hadir</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-info-subtle"><div class="fw-bold fs-5">{{ $summary['sakit'] }}</div><small>Sakit</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-warning-subtle"><div class="fw-bold fs-5">{{ $summary['izin'] }}</div><small>Izin</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-danger-subtle"><div class="fw-bold fs-5">{{ $summary['alpa'] }}</div><small>Alpa</small></div></div>
                    </div>
                    @if ($journal->attendances->isNotEmpty())
                        <ul class="list-group list-group-flush small">
                            @foreach ($journal->attendances as $att)
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold">{{ $att->student?->name }}</div>
                                        <small class="text-muted">{{ $att->student?->classroom?->name ?? '-' }}</small>
                                    </div>
                                    <span class="badge {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-muted small"><i class="bi bi-check-circle text-success me-1"></i>Seluruh anggota tercatat hadir.</div>
                    @endif
                </div>
            </div>

            @if ($journal->photo_url)
                <div class="card card-outline card-info shadow-sm">
                    <div class="card-header"><h3 class="card-title"><i class="bi bi-camera me-1"></i> Foto Dokumentasi</h3></div>
                    <div class="card-body text-center">
                        <a href="{{ $journal->photo_url }}" target="_blank">
                            <img src="{{ $journal->photo_url }}" alt="Foto Kegiatan Ekskul" class="img-fluid rounded shadow-sm">
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@stop
