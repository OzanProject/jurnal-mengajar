@extends('adminlte::page')

@section('title', 'Inspeksi Detail Jurnal')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Inspeksi & Supervisi Jurnal Mengajar</h1>
            <small class="text-muted">{{ $journal->teacher?->name }} • {{ $journal->date->translatedFormat('l, d F Y') }} ({{ $journal->period_range }})</small>
        </div>
        <a href="{{ route('kepsek.supervision.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Rincian Kegiatan Mengajar</h3>
                    <span class="badge {{ $journal->status->badgeClass() }} ms-auto">{{ $journal->status->label() }}</span>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-4">Guru Pengajar</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $journal->teacher?->name }} @if($journal->is_substitute)<span class="badge text-bg-info ms-1">Pengganti/Piket</span>@endif</dd>

                        <dt class="col-sm-4">Kelas / Mapel</dt>
                        <dd class="col-sm-8">
                            <span class="badge badge-rombel">{{ $journal->classroom?->name }}</span> — {{ $journal->subject?->name }}
                            @if ($journal->meeting_number)
                                <span class="badge badge-neutral ms-1">Pertemuan ke-{{ $journal->meeting_number }}</span>
                            @endif
                            @if ($journal->week_number)
                                <span class="badge badge-neutral ms-1">Minggu ke-{{ $journal->week_number }}</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4">Waktu Kirim</dt>
                        <dd class="col-sm-8">{{ $journal->submitted_at?->format('d/m/Y H:i') ?? 'Belum Dikirim (Draft)' }}</dd>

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
                        <h6 class="fw-semibold mb-2">Dokumentasi Foto KBM (Klik untuk Resolusi Penuh)</h6>
                        <a href="{{ asset('storage/'.$journal->photo_path) }}" target="_blank">
                            <img src="{{ asset('storage/'.$journal->photo_path) }}" alt="Foto KBM" class="img-fluid rounded border shadow-sm" style="max-height: 380px;">
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-outline card-success shadow-sm mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Rekap Presensi Siswa</h3>
                    <span class="badge text-bg-success ms-auto">Kehadiran {{ $summary['percentage'] }}%</span>
                </div>
                <div class="card-body">
                    <div class="row text-center g-2 mb-3">
                        <div class="col-3"><div class="p-2 rounded bg-success-subtle"><div class="fw-bold fs-5">{{ $summary['hadir'] }}</div><small>Hadir</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-info-subtle"><div class="fw-bold fs-5">{{ $summary['sakit'] }}</div><small>Sakit</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-warning-subtle"><div class="fw-bold fs-5">{{ $summary['izin'] }}</div><small>Izin</small></div></div>
                        <div class="col-3"><div class="p-2 rounded bg-danger-subtle"><div class="fw-bold fs-5">{{ $summary['alpa'] }}</div><small>Alpa</small></div></div>
                    </div>
                    @if ($journal->attendances->isEmpty())
                        <p class="text-muted small mb-0">Seluruh siswa ({{ $summary['total'] }}) hadir.</p>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($journal->attendances as $att)
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <span>{{ $att->student?->name }}</span>
                                    <span class="badge {{ $att->status->badgeClass() }}">{{ $att->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card card-outline card-warning shadow-sm">
                <div class="card-header"><h3 class="card-title"><i class="bi bi-shield-check me-1"></i> Panel Keputusan Supervisi</h3></div>
                <div class="card-body">
                    @if ($journal->status->value === 'verified')
                        <div class="alert alert-success small mb-3">
                            <i class="bi bi-check-circle-fill me-1"></i> Diverifikasi oleh <strong>{{ $journal->verifier?->name }}</strong> pada {{ $journal->verified_at?->format('d/m/Y H:i') }} {{ config('app.timezone_label', 'WIB') }}.
                        </div>
                    @endif

                    @if ($journal->principal_note)
                        <div class="alert alert-danger small mb-3">
                            <strong>Catatan Revisi Terakhir:</strong> {{ $journal->principal_note }}
                        </div>
                    @endif

                    @can('verify', $journal)
                        <form action="{{ route('kepsek.supervision.verify', $journal) }}" method="POST" class="mb-3">
                            @csrf
                            <input type="hidden" name="action" value="verify">
                            <button type="submit" class="btn btn-success w-100 btn-lg fw-semibold">
                                <i class="bi bi-check-circle me-1"></i> Verifikasi (ACC) & Kunci Jurnal
                            </button>
                        </form>
                        <hr>
                    @endcan

                    @can('requestRevision', $journal)
                        <form action="{{ route('kepsek.supervision.verify', $journal) }}" method="POST">
                            @csrf
                            <input type="hidden" name="action" value="revision">
                            <div class="mb-2">
                                <label class="form-label fw-semibold small">Catatan Perbaikan / Supervisi <span class="text-danger">*</span></label>
                                <textarea name="principal_note" rows="3" class="form-control" placeholder="Tuliskan catatan perbaikan yang jelas untuk guru..." required>{{ old('principal_note') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-outline-danger w-100 fw-semibold">
                                <i class="bi bi-arrow-return-left me-1"></i> Minta Revisi & Kirim Notifikasi WA
                            </button>
                        </form>
                    @else
                        @if ($journal->status->value === 'draft')
                            <p class="text-muted small mb-0">Jurnal ini masih berstatus <strong>Draft</strong> dan belum dikirim oleh guru.</p>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
    </div>
@stop
