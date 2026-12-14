@extends('adminlte::page')

@section('title', 'Dashboard Admin')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Dashboard Admin / Kurikulum</h1>
            <small class="text-muted">{{ $setting->name }} — Tahun Ajaran Aktif: <strong>{{ $activeYear?->display_label ?? 'Belum Diatur' }}</strong></small>
        </div>
        <span class="badge {{ $setting->wa_enabled ? 'text-bg-success' : 'text-bg-secondary' }} fs-6">
            <i class="bi bi-whatsapp me-1"></i> WA Gateway: {{ $setting->wa_enabled ? 'Aktif' : 'Nonaktif' }}
        </span>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary"><i class="bi bi-person-badge"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Guru Aktif</span>
                    <span class="info-box-number">{{ $stats['teachers'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success"><i class="bi bi-people"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Siswa Aktif</span>
                    <span class="info-box-number">{{ $stats['students'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-info"><i class="bi bi-door-open"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Rombel / Kelas</span>
                    <span class="info-box-number">{{ $stats['classrooms'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-warning"><i class="bi bi-calendar-week"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Jadwal KBM Aktif</span>
                    <span class="info-box-number">{{ $stats['schedules'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 align-items-start">
        <div class="col-lg-5">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-lightning-charge me-1"></i> Akses Cepat Administrasi</h3>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-12">
                            <a href="{{ route('admin.school-settings.edit') }}" class="btn btn-outline-primary btn-sm w-100 text-start py-2">
                                <i class="bi bi-building-gear me-2"></i>Profil Sekolah, Kop PDF &amp; WhatsApp
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.academic-years.index') }}" class="btn btn-outline-secondary btn-sm w-100 text-start py-2">
                                <i class="bi bi-calendar-range me-2"></i>Tahun Ajaran
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-secondary btn-sm w-100 text-start py-2">
                                <i class="bi bi-calendar-week me-2"></i>Jadwal KBM
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary btn-sm w-100 text-start py-2">
                                <i class="bi bi-person-badge me-2"></i>Data Guru
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary btn-sm w-100 text-start py-2">
                                <i class="bi bi-people me-2"></i>Data Siswa
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.extracurriculars.index') }}" class="btn btn-outline-info btn-sm w-100 text-start py-2">
                                <i class="bi bi-trophy me-2"></i>Ekstrakurikuler
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.coaches.index') }}" class="btn btn-outline-warning btn-sm w-100 text-start py-2">
                                <i class="bi bi-person-vcard me-2"></i>Pembina Ekskul
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm w-100 text-start py-2">
                                <i class="bi bi-person-lock me-2"></i>Pengguna Sistem
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('reports.index') }}" class="btn btn-outline-success btn-sm w-100 text-start py-2">
                                <i class="bi bi-file-earmark-bar-graph me-2"></i>Pusat Laporan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card card-outline card-success shadow-sm">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h3 class="card-title"><i class="bi bi-whatsapp me-1"></i> Log Notifikasi WhatsApp Terbaru</h3>
                    <a href="{{ route('admin.whatsapp-logs.index') }}" class="btn btn-sm btn-outline-success ms-auto">Lihat Semua</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Penerima</th>
                                    <th>Tipe</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentWaLogs as $log)
                                    <tr>
                                        <td class="text-nowrap small">{{ $log->created_at->format('d/m H:i') }}</td>
                                        <td>
                                            <div class="fw-semibold small">{{ $log->recipient_name }}</div>
                                            <div class="text-muted small">{{ $log->recipient_phone }}</div>
                                        </td>
                                        <td><span class="badge {{ $log->type->badgeClass() }}">{{ $log->type->label() }}</span></td>
                                        <td><span class="badge {{ $log->status->badgeClass() }}">{{ $log->status->label() }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Belum ada aktivitas pengiriman WhatsApp.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
