<?php

namespace App\Jobs;

use App\Enums\WhatsappLogStatus;
use App\Models\SchoolSetting;
use App\Models\WhatsappLog;
use App\Services\WhatsappGatewayService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsappNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 90;

    /**
     * @var list<int>
     */
    public array $backoff = [15, 45, 90];

    public function __construct(public int $whatsappLogId) {}

    public function handle(WhatsappGatewayService $gatewayService): void
    {
        $log = WhatsappLog::query()->find($this->whatsappLogId);

        if (! $log) {
            return;
        }

        $setting = SchoolSetting::current();

        if (! $setting->wa_enabled) {
            $log->update([
                'status' => WhatsappLogStatus::Failed,
                'response_payload' => 'Pengiriman dibatalkan karena fitur WhatsApp sedang nonaktif.',
            ]);

            return;
        }

        if (! app()->runningUnitTests()) {
            sleep(random_int(2, 5));
        }

        $result = $gatewayService->sendMessage($log->recipient_phone, $log->message, $setting);

        if ($result['success']) {
            $log->update([
                'status' => WhatsappLogStatus::Sent,
                'response_payload' => $result['response'],
                'sent_at' => now(),
            ]);

            return;
        }

        $log->update([
            'status' => WhatsappLogStatus::Failed,
            'response_payload' => $result['response'],
        ]);
    }
}
