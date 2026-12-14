@extends('adminlte::page')

@section('title', 'Audit Log WhatsApp')

@section('content_header')
    <h1 class="h4 mb-0 fw-semibold">Audit Trail Notifikasi WhatsApp</h1>
@stop

@section('content')
    @include('partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success"><i class="bi bi-check2-all"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Terkirim</span>
                    <span class="info-box-number">{{ $summary['sent'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-secondary"><i class="bi bi-hourglass-split"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Antrean (Pending)</span>
                    <span class="info-box-number">{{ $summary['pending'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-danger"><i class="bi bi-x-octagon"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Gagal</span>
                    <span class="info-box-number">{{ $summary['failed'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-success shadow-sm">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Tipe Notifikasi</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($typeFilter === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('admin.whatsapp-logs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="whatsapp-logs">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="whatsapp-logs">0</strong> log dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="whatsapp-logs"><i class="bi bi-x-lg me-1"></i> Batal Pilih</button>
            </div>
            <form action="{{ route('admin.whatsapp-logs.bulk-action') }}" method="POST" data-bulk-form="whatsapp-logs" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <button type="submit" class="btn btn-sm btn-warning" data-bulk-trigger="whatsapp-logs" data-bulk-action="retry" data-bulk-confirm="Kirim ulang pesan berstatus Gagal dari :count log terpilih?">
                    <i class="bi bi-arrow-repeat me-1"></i> Kirim Ulang (Gagal)
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="whatsapp-logs" data-bulk-action="delete" data-bulk-confirm="Hapus :count riwayat log WhatsApp terpilih?">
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
                                <input type="checkbox" class="form-check-input" data-bulk-all="whatsapp-logs" title="Pilih semua di halaman ini">
                            </th>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th>Waktu</th>
                            <th>Penerima</th>
                            <th>Tipe</th>
                            <th>Status</th>
                            <th>Terkirim Pada</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" data-bulk-item="whatsapp-logs" value="{{ $log->id }}">
                                </td>
                                <td class="text-center text-muted small">{{ ($logs->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="small text-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $log->recipient_name }}</div>
                                    <small class="text-muted font-monospace">{{ $log->recipient_phone }}</small>
                                </td>
                                <td><span class="badge {{ $log->type->badgeClass() }}">{{ $log->type->label() }}</span></td>
                                <td><span class="badge {{ $log->status->badgeClass() }}">{{ $log->status->label() }}</span></td>
                                <td class="small text-nowrap">{{ $log->sent_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-info"
                                        data-bs-toggle="modal"
                                        data-bs-target="#waLogDetailModal"
                                        data-id="{{ $log->id }}"
                                        data-message="{{ $log->message }}"
                                        data-payload="{{ $log->response_payload ?? '(Belum ada respons)' }}">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>
                                    @if ($log->status->value === 'failed')
                                        <form action="{{ route('admin.whatsapp-logs.retry', $log) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-warning">
                                                <i class="bi bi-arrow-repeat me-1"></i> Kirim Ulang
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada log notifikasi WhatsApp.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer">{{ $logs->links() }}</div>
        @endif
    </div>

    {{-- Reusable Detail Modal (outside table/card) --}}
    <div class="modal fade" id="waLogDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-whatsapp me-2 text-success"></i>Detail Transmisi WhatsApp <span id="waLogDetailId"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Isi Pesan</label>
                        <pre id="waLogDetailMessage" class="p-3 bg-body-tertiary border rounded small mb-0" style="white-space: pre-wrap;"></pre>
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Payload Respons Gateway</label>
                        <pre id="waLogDetailPayload" class="p-3 bg-body-tertiary border rounded small mb-0" style="white-space: pre-wrap;"></pre>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const detailModal = document.getElementById('waLogDetailModal');
    if (!detailModal) return;

    detailModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('waLogDetailId').textContent = '#' + (btn.dataset.id || '');
        document.getElementById('waLogDetailMessage').textContent = btn.dataset.message || '';
        document.getElementById('waLogDetailPayload').textContent = btn.dataset.payload || '(Belum ada respons)';
    });
});
</script>
@stop
