<?php

namespace App\Services;

use App\Models\SchoolSetting;
use App\Models\User;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class DocumentSignatureService
{
    public function generateToken(User $teacher, string $month, SchoolSetting $setting): string
    {
        $payload = "{$teacher->id}|{$month}|{$setting->npsn}";
        $hmac = hash_hmac('sha256', $payload, (string) config('app.key'));

        return base64_encode("{$teacher->id}|{$month}|".substr($hmac, 0, 24));
    }

    /**
     * @return array{valid: bool, teacher: ?User, month: ?string, setting: SchoolSetting}
     */
    public function verifyToken(string $token): array
    {
        $setting = SchoolSetting::current();
        $decoded = base64_decode($token, true);

        if ($decoded === false) {
            return ['valid' => false, 'teacher' => null, 'month' => null, 'setting' => $setting];
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 3) {
            return ['valid' => false, 'teacher' => null, 'month' => null, 'setting' => $setting];
        }

        [$teacherId, $month, $signature] = $parts;
        $teacher = User::query()->find((int) $teacherId);

        if (! $teacher || preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            return ['valid' => false, 'teacher' => null, 'month' => null, 'setting' => $setting];
        }

        $expected = substr(hash_hmac('sha256', "{$teacher->id}|{$month}|{$setting->npsn}", (string) config('app.key')), 0, 24);
        $valid = hash_equals($expected, $signature);

        return [
            'valid' => $valid,
            'teacher' => $valid ? $teacher : null,
            'month' => $valid ? $month : null,
            'setting' => $setting,
        ];
    }

    /**
     * Render a base64 PNG data URI QR Code for embedding reliably inside DomPDF.
     */
    public function generateQrDataUri(string $verificationUrl): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale' => 5,
            'outputBase64' => true,
        ]);

        return (string) (new QRCode($options))->render($verificationUrl);
    }
}
