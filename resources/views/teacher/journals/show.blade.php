@extends('adminlte::page')

@section('title', 'Detail Jurnal Mengajar')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Detail Jurnal Mengajar</h1>
            <small class="text-muted">
                {{ $journal->date->translatedFormat('l, d F Y') }}
                @if ($journal->week_number) • Minggu ke-{{ $journal->week_number }} @endif
                @if ($journal->meeting_number) • Pertemuan ke-{{ $journal->meeting_number }} @endif
                • {{ $journal->period_range }}
            </small>
        </div>
        <div class="d-flex gap-2">
            @can('update', $journal)
                <a href="{{ route('guru.journals.edit', $journal) }}" class="btn btn-sm btn-warning">
                    <i class="bi bi-pencil me-1"></i> Edit Jurnal
                </a>
            @endcan
            <a href="{{ route('guru.journals.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @if ($journal->status->value === 'verified')
        <div class="alert alert-success">
            <i class="bi bi-lock-fill me-2"></i>Jurnal ini telah <strong>Terverifikasi (ACC)</strong> oleh {{ $journal->verifier?->name }} pada {{ $journal->verified_at?->format('d/m/Y H:i') }} {{ config('app.timezone_label', 'WIB') }} dan terkunci secara permanen.
        </div>
    @elseif ($journal->status->value === 'revision')
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Perlu Revisi:</strong> {{ $journal->principal_note }}
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Ringkasan Kegiatan Belajar Mengajar</h3>
                    <span class="badge {{ $journal->status->badgeClass() }} ms-auto">{{ $journal->status->label() }}</span>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Kelas / Rombel</dt>
                        <dd class="col-sm-8">
                            <span class="badge badge-rombel">{{ $journal->classroom?->name }}</span>
                            @if ($journal->meeting_number)
                                <span class="badge badge-neutral ms-1">Pertemuan ke-{{ $journal->meeting_number }}</span>
                            @endif
                            @if ($journal->week_number)
                                <span class="badge badge-neutral ms-1">Minggu ke-{{ $journal->week_number }}</span>
                            @endif
                            @if ($journal->is_substitute)
                                <span class="badge text-bg-info ms-1">Jam Pengganti / Piket</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4">Mata Pelajaran</dt>
                        <dd class="col-sm-8">{{ $journal->subject?->name }}</dd>

                        <dt class="col-sm-4">Target Belajar (KD/TP/ATP)</dt>
                        <dd class="col-sm-8" style="white-space: pre-line;">{{ $journal->learning_objective ?? '-' }}</dd>

                        <dt class="col-sm-4">Materi Pokok</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $journal->topic }}</dd>

                        <dt class="col-sm-4">Kegiatan Pembelajaran</dt>
                        <dd class="col-sm-8" style="white-space: pre-line;">{{ $journal->learning_activities }}</dd>

                        <dt class="col-sm-4">Evaluasi / Penilaian / PR</dt>
                        <dd class="col-sm-8" style="white-space: pre-line;">{{ $journal->evaluation ?? '-' }}</dd>

                        <dt class="col-sm-4">Kendala KBM</dt>
                        <dd class="col-sm-8" style="white-space: pre-line;">{{ $journal->notes ?? '-' }}</dd>

                        <dt class="col-sm-4">Refleksi & Tindak Lanjut</dt>
                        <dd class="col-sm-8" style="white-space: pre-line;">{{ $journal->follow_up ?? '-' }}</dd>
                    </dl>

                    @if ($journal->photo_path)
                        <hr>
                        <div class="fw-semibold mb-2">Dokumentasi Kegiatan KBM</div>
                        <a href="{{ asset('storage/'.$journal->photo_path) }}" target="_blank">
                            <img src="{{ asset('storage/'.$journal->photo_path) }}" alt="Foto KBM" class="img-fluid rounded border" style="max-height: 360px;">
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-outline card-success shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Rekap Kehadiran Siswa</h3>
                    <span class="badge text-bg-success ms-auto">Kehadiran {{ $summary['percentage'] }}%</span>
                </div>
                <div class="card-body">
                    <div class="row text-center g-2 mb-3">
                        <div class="col-3"><div class="p-2 rounded bg-success-subtle"><div class="fw-bold fs-5">{{ $summary['hadir'] }}</div><small>Hadir</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-info-subtle"><div class="fw-bold fs-5">{{ $summary['sakit'] }}</div><small>Sakit</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-warning-subtle"><div class="fw-bold fs-5">{{ $summary['izin'] }}</div><small>Izin</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-danger-subtle"><div class="fw-bold fs-5">{{ $summary['alpa'] }}</div><small>Alpa</small></div></div>
                    </div>

                    <h6 class="fw-semibold">Daftar Siswa Tidak Hadir</h6>
                    @if ($journal->attendances->isEmpty())
                        <p class="text-muted small mb-0">Seluruh siswa ({{ $summary['total'] }} siswa — 100%) tercatat hadir.</p>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($journal->attendances as $att)
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <span>{{ $att->student?->name }}</span>
                                    <span class="badge {{ $att->status->badgeClass() }}">{{ $att->status->label() }} ({{ $att->status->value }})</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop
