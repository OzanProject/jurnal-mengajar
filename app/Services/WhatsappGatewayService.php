<?php

namespace App\Services;

use App\Enums\WhatsappProvider;
use App\Models\SchoolSetting;
use App\Support\PhoneNormalizer;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsappGatewayService
{
    /**
     * Send a WhatsApp text message via the configured gateway provider.
     *
     * @return array{success: bool, status_code: int|null, response: string}
     */
    public function sendMessage(string $phone, string $message, ?SchoolSetting $setting = null): array
    {
        $setting ??= SchoolSetting::current();
        $normalizedPhone = PhoneNormalizer::normalize($phone);

        if (! $normalizedPhone) {
            return [
                'success' => false,
                'status_code' => null,
                'response' => 'Nomor WhatsApp penerima tidak valid atau kosong.',
            ];
        }

        $url = $setting->effectiveGatewayUrl();
        $token = $setting->effectiveApiToken();
        $provider = $setting->wa_provider ?? WhatsappProvider::Fonnte;

        if ($token === '') {
            return [
                'success' => false,
                'status_code' => null,
                'response' => 'API Token WhatsApp Gateway belum dikonfigurasi.',
            ];
        }

        try {
            $response = $this->dispatchProviderRequest($provider, $url, $token, $normalizedPhone, $message);

            return [
                'success' => $response->successful(),
                'status_code' => $response->status(),
                'response' => mb_substr($response->body(), 0, 2000),
            ];
        } catch (Throwable $exception) {
            return [
                'success' => false,
                'status_code' => null,
                'response' => $exception->getMessage(),
            ];
        }
    }

    protected function dispatchProviderRequest(
        WhatsappProvider $provider,
        string $url,
        string $token,
        string $phone,
        string $message
    ): Response {
        return match ($provider) {
            WhatsappProvider::Fonnte => Http::timeout(20)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post($url, [
                    'target' => $phone,
                    'message' => $message,
                ]),

            WhatsappProvider::Wablas => Http::timeout(20)
                ->withHeaders(['Authorization' => $token])
                ->post($url, [
                    'phone' => $phone,
                    'message' => $message,
                ]),

            WhatsappProvider::Starsender => Http::timeout(20)
                ->withHeaders(['Authorization' => $token])
                ->post($url, [
                    'messageType' => 'text',
                    'to' => $phone,
                    'body' => $message,
                ]),

            WhatsappProvider::MetaCloud => Http::timeout(20)
                ->withToken($token)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $phone,
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]),
        };
    }
}
