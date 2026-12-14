<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsappNotificationJob;
use App\Models\WhatsappLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WhatsappLogController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $typeFilter = trim((string) $request->query('type', ''));

        $logs = WhatsappLog::query()
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($typeFilter !== '', fn ($q) => $q->where('type', $typeFilter))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $statuses = WhatsappLogStatus::cases();
        $types = WhatsappLogType::cases();

        $summary = [
            'sent' => WhatsappLog::query()->where('status', WhatsappLogStatus::Sent)->count(),
            'pending' => WhatsappLog::query()->where('status', WhatsappLogStatus::Pending)->count(),
            'failed' => WhatsappLog::query()->where('status', WhatsappLogStatus::Failed)->count(),
        ];

        return view('admin.whatsapp-logs.index', compact('logs', 'statuses', 'types', 'statusFilter', 'typeFilter', 'summary'));
    }

    public function retry(WhatsappLog $whatsappLog): RedirectResponse
    {
        $whatsappLog->update([
            'status' => WhatsappLogStatus::Pending,
            'response_payload' => null,
        ]);

        SendWhatsappNotificationJob::dispatch($whatsappLog->id);

        return redirect()
            ->route('admin.whatsapp-logs.index')
            ->with('success', "Pesan ke {$whatsappLog->recipient_name} ({$whatsappLog->recipient_phone}) telah dimasukkan kembali ke antrean kirim.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['retry', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:whatsapp_logs,id'],
        ]);

        $ids = array_map('intval', $validated['ids']);

        if ($validated['action'] === 'delete') {
            $deleted = WhatsappLog::query()->whereIn('id', $ids)->delete();

            return redirect()
                ->back()
                ->with('success', "{$deleted} riwayat log WhatsApp berhasil dihapus secara massal.");
        }

        $failedLogs = WhatsappLog::query()
            ->whereIn('id', $ids)
            ->where('status', WhatsappLogStatus::Failed)
            ->get();

        foreach ($failedLogs as $log) {
            /** @var WhatsappLog $log */
            $log->update([
                'status' => WhatsappLogStatus::Pending,
                'response_payload' => null,
            ]);
            SendWhatsappNotificationJob::dispatch($log->id);
        }

        return redirect()
            ->back()
            ->with('success', "{$failedLogs->count()} pesan WhatsApp berstatus Gagal telah dimasukkan kembali ke antrean kirim.");
    }
}
