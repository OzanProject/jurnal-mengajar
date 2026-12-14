@extends('adminlte::page')

@section('title', 'Jadwal Mengajar Hari Ini')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Jadwal Mengajar Hari Ini</h1>
            <small class="text-muted">{{ $today->translatedFormat('l, d F Y') }} • {{ $activeYear?->display_label ?? 'Tahun Ajaran Belum Aktif' }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('guru.journals.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Jurnal Piket / Pengganti
            </a>
            <a href="{{ route('reports.teacher-monthly.pdf', ['month' => $today->format('Y-m')]) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF Bulan Ini
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @if ($isHoliday)
        <div class="alert alert-info">
            <i class="bi bi-calendar-event me-2"></i>Hari ini tercatat sebagai <strong>Hari Libur</strong> di kalender sekolah.
        </div>
    @endif

    @if ($isOnDutyToday)
        <div class="alert alert-primary d-flex flex-wrap justify-content-between align-items-center gap-2 shadow-sm">
            <div>
                <i class="bi bi-shield-check me-2"></i><strong>Anda Bertugas sebagai Guru Piket Hari Ini!</strong>
                <span class="small ms-1">Gunakan tombol di samping jika mengisi kelas pengganti guru yang berhalangan.</span>
            </div>
            <a href="{{ route('guru.journals.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Input Jurnal Piket / Pengganti
            </a>
        </div>
    @elseif ($todayDutyOfficers->isNotEmpty())
        <div class="bg-body-tertiary border rounded px-3 py-2 mb-3 small d-flex flex-wrap align-items-center gap-2">
            <span class="badge text-bg-info"><i class="bi bi-shield-check me-1"></i> Petugas Piket Hari Ini</span>
            <span>{{ $todayDutyOfficers->pluck('teacher.name')->filter()->implode(' • ') }}</span>
        </div>
    @endif

    @if ($revisionJournals->isNotEmpty())
        <div class="alert alert-danger shadow-sm">
            <div class="fw-bold mb-2"><i class="bi bi-exclamation-octagon-fill me-1"></i> Terdapat {{ $revisionJournals->count() }} Jurnal Membutuhkan Revisi Kepala Sekolah:</div>
            <div class="list-group list-group-flush">
                @foreach ($revisionJournals as $rev)
                    <div class="list-group-item bg-transparent px-0 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <strong>{{ $rev->date->format('d/m/Y') }}</strong> — {{ $rev->classroom?->name }} ({{ $rev->subject?->name }})
                            <div class="small text-body-emphasis mt-1"><i class="bi bi-chat-left-quote me-1"></i>Catatan: "{{ $rev->principal_note }}"</div>
                        </div>
                        <a href="{{ route('guru.journals.edit', $rev) }}" class="btn btn-sm btn-danger">
                            <i class="bi bi-pencil-square me-1"></i> Perbaiki Sekarang
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary"><i class="bi bi-calendar-check"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Jadwal Hari Ini</span>
                    <span class="info-box-number">{{ $scheduleCards->count() }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-secondary"><i class="bi bi-file-earmark-diff"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Draft Belum Dikirim</span>
                    <span class="info-box-number">{{ $draftCount }}</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success"><i class="bi bi-journal-check"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Jurnal Bulan Ini</span>
                    <span class="info-box-number">{{ $monthlyCount }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-2 d-flex flex-wrap gap-2 small">
        <span class="badge text-bg-secondary">Abu-abu: Belum Waktunya</span>
        <span class="badge text-bg-warning">Kuning: Belum Diisi</span>
        <span class="badge text-bg-success">Hijau: Sudah Tersimpan</span>
    </div>

    <div class="row g-3">
        @forelse ($scheduleCards as $card)
            @php
                $schedule = $card['schedule'];
                $journal = $card['journal'];
                $borderClass = match($card['card_color']) {
                    'success' => 'border-success',
                    'warning' => 'border-warning',
                    default => 'border-secondary',
                };
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm h-100 border-top border-4 {{ $borderClass }}">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge badge-rombel fs-6">{{ $schedule->classroom?->name }}</span>
                            <span class="badge text-bg-{{ $card['card_color'] }}">{{ $card['state_label'] }}</span>
                        </div>

                        <h5 class="fw-bold mb-1">{{ $schedule->subject?->name }}</h5>
                        <p class="text-muted small mb-3">
                            <i class="bi bi-clock me-1"></i>{{ $schedule->period_range }} ({{ $card['time_range'] }} {{ config('app.timezone_label', 'WIB') }})
                        </p>

                        <div class="mt-auto">
                            @if ($journal)
                                <div class="d-flex gap-2">
                                    <a href="{{ route('guru.journals.show', $journal) }}" class="btn btn-outline-primary btn-sm flex-fill">
                                        <i class="bi bi-eye me-1"></i> Lihat Detail
                                    </a>
                                    @can('update', $journal)
                                        <a href="{{ route('guru.journals.edit', $journal) }}" class="btn btn-warning btn-sm flex-fill">
                                            <i class="bi bi-pencil me-1"></i> Edit / Kirim
                                        </a>
                                    @endcan
                                </div>
                            @else
                                <a href="{{ route('guru.journals.create', ['schedule_id' => $schedule->id]) }}" class="btn btn-primary w-100 py-2 fw-semibold">
                                    <i class="bi bi-pencil-square me-1"></i> Isi Jurnal Sekarang
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                        <div class="fw-semibold">Tidak ada jadwal mengajar rutin untuk Anda hari ini.</div>
                        <p class="small mb-3">Jika Anda bertugas sebagai guru piket atau mengisi jam pengganti, gunakan tombol di bawah.</p>
                        <a href="{{ route('guru.journals.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Input Jurnal Pengganti / Piket
                        </a>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
@stop
