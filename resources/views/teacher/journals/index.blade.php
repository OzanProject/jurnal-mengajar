@extends('adminlte::page')

@section('title', 'Riwayat Jurnal Saya')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h4 mb-0 fw-semibold">Riwayat Jurnal Mengajar Saya</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.teacher-monthly.pdf', ['month' => $month]) }}" target="_blank" class="btn btn-sm btn-danger">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF ({{ $month }})
            </a>
            <a href="{{ route('guru.journals.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Jurnal Pengganti
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('guru.journals.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="teacher-journals">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="teacher-journals">0</strong> jurnal dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="teacher-journals"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
            </div>
            <form action="{{ route('guru.journals.bulk-action') }}" method="POST" data-bulk-form="teacher-journals" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="teacher-journals" data-bulk-action="submit" data-bulk-confirm="Kirim jurnal berstatus Draft/Revisi dari :count item terpilih ke Kepala Sekolah?">
                    <i class="bi bi-send-check me-1"></i> Kirim ke Kepsek
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="teacher-journals" data-bulk-action="delete" data-bulk-confirm="Hapus :count jurnal terpilih (jurnal yang sudah ACC tidak akan dihapus)?">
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
                                <input type="checkbox" class="form-check-input" data-bulk-all="teacher-journals" title="Pilih semua jurnal yang dapat diubah">
                            </th>
                            <th>Tanggal & Jam</th>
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
                                    @if ($journal->status->value !== 'verified')
                                        <input type="checkbox" class="form-check-input" data-bulk-item="teacher-journals" value="{{ $journal->id }}">
                                    @else
                                        <i class="bi bi-lock-fill text-muted small" title="Sudah ACC (terkunci)"></i>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $journal->date->format('d/m/Y') }}</div>
                                    <small class="text-muted">
                                        {{ $journal->period_range }}
                                        @if ($journal->meeting_number) • Pert. {{ $journal->meeting_number }} @endif
                                        @if ($journal->week_number) • Mg {{ $journal->week_number }} @endif
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge-rombel">{{ $journal->classroom?->name }}</span>
                                    <div class="small mt-1">{{ $journal->subject?->name }}</div>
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
                                </td>
                                <td><span class="badge {{ $journal->status->badgeClass() }}">{{ $journal->status->label() }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('guru.journals.show', $journal) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                    @can('update', $journal)
                                        <a href="{{ route('guru.journals.edit', $journal) }}" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('delete', $journal)
                                        <form action="{{ route('guru.journals.destroy', $journal) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus jurnal ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada jurnal pada periode ini.</td></tr>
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
