<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SchoolLevel;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Enums\WhatsappProvider;
use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use App\Models\WhatsappLog;
use App\Services\WhatsappGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolSettingController extends Controller
{
    public function edit(): View
    {
        $setting = SchoolSetting::current();
        $groupedLevels = SchoolLevel::groupedCases();
        $groupedTimezones = SchoolSetting::groupedTimezones();
        $providers = WhatsappProvider::cases();

        return view('admin.school-settings.edit', compact('setting', 'groupedLevels', 'groupedTimezones', 'providers'));
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = SchoolSetting::current();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'level' => ['required', Rule::enum(SchoolLevel::class)],
            'custom_level' => ['nullable', 'required_if:level,'.SchoolLevel::Lainnya->value, 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'agency_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'right_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'principal_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_agency_logo' => ['nullable', 'boolean'],
            'remove_right_logo' => ['nullable', 'boolean'],
            'remove_principal_signature' => ['nullable', 'boolean'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'timezone' => [
                'nullable',
                'string',
                'max:64',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && $value !== '' && $value !== 'custom' && ! in_array((string) $value, timezone_identifiers_list(), true)) {
                        $fail('Zona waktu yang dipilih tidak valid.');
                    }
                },
            ],
            'custom_timezone' => ['nullable', 'required_if:timezone,custom', 'string', 'max:64', 'timezone:all'],
            'principal_name' => ['required', 'string', 'max:255'],
            'principal_nip' => ['nullable', 'string', 'max:30'],
            'principal_phone' => ['nullable', 'string', 'max:20'],
            'curriculum_head_name' => ['nullable', 'string', 'max:255'],
            'curriculum_head_nip' => ['nullable', 'string', 'max:40'],
            'wa_enabled' => ['nullable', 'boolean'],
            'wa_provider' => ['required', Rule::enum(WhatsappProvider::class)],
            'wa_gateway_url' => ['nullable', 'url', 'max:255'],
            'wa_api_token' => ['nullable', 'string', 'max:500'],
            'wa_reminder_time' => ['required', 'date_format:H:i'],
            'wa_digest_time' => ['required', 'date_format:H:i'],
            'wa_alpa_alert_enabled' => ['nullable', 'boolean'],
            'wa_notify_parent' => ['nullable', 'boolean'],
        ]);

        foreach ([
            'logo' => 'logo_path',
            'agency_logo' => 'agency_logo_path',
            'right_logo' => 'right_logo_path',
            'principal_signature' => 'principal_signature_path',
        ] as $inputName => $columnName) {
            if ($request->hasFile($inputName)) {
                if ($setting->{$columnName} && Storage::disk('public')->exists($setting->{$columnName})) {
                    Storage::disk('public')->delete($setting->{$columnName});
                }
                $setting->{$columnName} = $request->file($inputName)->store('school', 'public');
            } elseif ($request->boolean('remove_'.$inputName)) {
                if ($setting->{$columnName} && Storage::disk('public')->exists($setting->{$columnName})) {
                    Storage::disk('public')->delete($setting->{$columnName});
                }
                $setting->{$columnName} = null;
            }
        }

        $isCustomLevel = $validated['level'] === SchoolLevel::Lainnya->value;
        $rawTimezone = (string) ($validated['timezone'] ?? '');
        $resolvedTimezone = $rawTimezone === 'custom'
            ? trim((string) ($validated['custom_timezone'] ?? 'Asia/Jakarta'))
            : ($rawTimezone !== '' ? trim($rawTimezone) : ($setting->timezone ?: 'Asia/Jakarta'));

        $setting->fill([
            'name' => $validated['name'],
            'agency_name' => isset($validated['agency_name']) && trim((string) $validated['agency_name']) !== '' ? trim((string) $validated['agency_name']) : null,
            'npsn' => $validated['npsn'] ?? null,
            'level' => $validated['level'],
            'custom_level' => $isCustomLevel ? trim((string) ($validated['custom_level'] ?? '')) : null,
            'address' => $validated['address'] ?? null,
            'city' => isset($validated['city']) && trim((string) $validated['city']) !== '' ? trim((string) $validated['city']) : null,
            'email' => isset($validated['email']) && trim((string) $validated['email']) !== '' ? trim((string) $validated['email']) : null,
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== '' ? trim((string) $validated['phone']) : null,
            'timezone' => $resolvedTimezone !== '' ? $resolvedTimezone : 'Asia/Jakarta',
            'principal_name' => $validated['principal_name'],
            'principal_nip' => $validated['principal_nip'] ?? null,
            'principal_phone' => $validated['principal_phone'] ?? null,
            'curriculum_head_name' => isset($validated['curriculum_head_name']) && trim((string) $validated['curriculum_head_name']) !== '' ? trim((string) $validated['curriculum_head_name']) : null,
            'curriculum_head_nip' => isset($validated['curriculum_head_nip']) && trim((string) $validated['curriculum_head_nip']) !== '' ? trim((string) $validated['curriculum_head_nip']) : null,
            'wa_enabled' => $request->boolean('wa_enabled'),
            'wa_provider' => $validated['wa_provider'],
            'wa_gateway_url' => $validated['wa_gateway_url'] ?? null,
            'wa_reminder_time' => $validated['wa_reminder_time'].':00',
            'wa_digest_time' => $validated['wa_digest_time'].':00',
            'wa_alpa_alert_enabled' => $request->boolean('wa_alpa_alert_enabled'),
            'wa_notify_parent' => $request->boolean('wa_notify_parent'),
        ]);

        if (! empty($validated['wa_api_token'])) {
            $setting->wa_api_token = $validated['wa_api_token'];
        }

        $setting->save();

        return redirect()
            ->route('admin.school-settings.edit')
            ->with('success', 'Profil sekolah dan konfigurasi WhatsApp Gateway berhasil diperbarui.');
    }

    public function testWhatsapp(Request $request, WhatsappGatewayService $gatewayService): RedirectResponse
    {
        $validated = $request->validate([
            'test_phone' => ['required', 'string', 'max:20'],
        ]);

        $setting = SchoolSetting::current();
        $tz = $setting->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $message = "Tes Koneksi WhatsApp Gateway\n{$setting->name}\nWaktu: ".now($tz)->format('d/m/Y H:i:s').' '.$setting->timezone_label;

        $result = $gatewayService->sendMessage($validated['test_phone'], $message, $setting);

        WhatsappLog::query()->create([
            'recipient_phone' => $validated['test_phone'],
            'recipient_name' => 'Tes Koneksi Admin',
            'type' => WhatsappLogType::Reminder,
            'message' => $message,
            'status' => $result['success'] ? WhatsappLogStatus::Sent : WhatsappLogStatus::Failed,
            'response_payload' => $result['response'],
            'sent_at' => $result['success'] ? now() : null,
        ]);

        if ($result['success']) {
            return redirect()
                ->route('admin.school-settings.edit')
                ->with('success', 'Pesan tes WhatsApp berhasil dikirim.');
        }

        return redirect()
            ->route('admin.school-settings.edit')
            ->with('error', 'Gagal mengirim pesan tes WA: '.$result['response']);
    }
}
