@php
    $isCompact = (bool) ($compact ?? false);
    $semesterNum = $activeYear?->semester?->value === 'genap' ? '2' : '1';
    $semesterLabel = $activeYear?->semester ? strtoupper($activeYear->semester->label()) : '';

    $agencyLogo = $pdfAssets['agency_logo'] ?? null;
    $schoolLogo = $pdfAssets['logo'] ?? null;
    $customRightLogo = $pdfAssets['right_logo'] ?? null;

    // Standar Kop Surat Dinas Indonesia:
    // Kiri = Logo Pemda/Instansi, Kanan = Logo Sekolah (atau Logo Kanan Khusus jika diunggah).
    // Jika hanya Logo Sekolah yang diunggah (tanpa Logo Pemda), tampilkan di sisi kiri.
    $leftLogo = $agencyLogo ?: $schoolLogo;
    $rightLogo = $customRightLogo ?: ($agencyLogo ? $schoolLogo : null);

    $agencyLines = collect(preg_split('/\r\n|\r|\n|\|/', (string) ($setting->agency_name ?? '')) ?: [])
        ->map(static fn (string $line): string => trim($line))
        ->filter()
        ->values();

    $rawAddress = trim((string) ($setting->address ?? ''));
    $formattedAddress = $rawAddress !== ''
        ? (preg_match('/^alamat\s*:/i', $rawAddress) ? $rawAddress : 'Alamat : '.$rawAddress)
        : '';

    $logoHeight = $isCompact ? '52px' : '64px';
    $logoMaxWidth = $isCompact ? '68px' : '78px';
    $agencyFontSize = $isCompact ? '11pt' : '13pt';
    $schoolFontSize = $isCompact ? '13.5pt' : '16pt';
    $metaFontSize = $isCompact ? '8pt' : '9.5pt';
@endphp

<div style="font-family: 'Times New Roman', 'DejaVu Serif', Georgia, serif; color: #000000; margin-bottom: {{ $isCompact ? '6px' : '10px' }};">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 15%; vertical-align: middle; text-align: center; padding: 0 4px 4px 0;">
                @if ($leftLogo)
                    <img src="{{ $leftLogo }}" alt="Logo Kiri" style="max-height: {{ $logoHeight }}; max-width: {{ $logoMaxWidth }}; width: auto; height: auto;">
                @endif
            </td>
            <td style="width: 70%; vertical-align: middle; text-align: center; padding: 0 6px 4px 6px; line-height: 1.2;">
                @foreach ($agencyLines as $agencyLine)
                    <div style="font-size: {{ $agencyFontSize }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px;">
                        {{ $agencyLine }}
                    </div>
                @endforeach

                <div style="font-size: {{ $schoolFontSize }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px; margin-top: 1px;">
                    {{ $setting->name }}
                </div>

                @if ($formattedAddress !== '')
                    <div style="font-size: {{ $metaFontSize }}; margin-top: 2px;">
                        {{ $formattedAddress }}
                    </div>
                @endif

                @if ($setting->email || $setting->phone || $setting->npsn)
                    <div style="font-size: {{ $metaFontSize }}; margin-top: 1px;">
                        @if ($setting->email)
                            <span>E-mail : <span style="color: #0000ee; font-style: italic; text-decoration: underline;">{{ $setting->email }}</span></span>
                        @endif
                        @if ($setting->phone)
                            <span style="{{ $setting->email ? 'margin-left: 8px;' : '' }}">Telp. : {{ $setting->phone }}</span>
                        @endif
                        @if ($setting->npsn)
                            <span style="{{ ($setting->email || $setting->phone) ? 'margin-left: 8px;' : '' }}">NPSN : {{ $setting->npsn }}</span>
                        @endif
                    </div>
                @endif
            </td>
            <td style="width: 15%; vertical-align: middle; text-align: center; padding: 0 0 4px 4px;">
                @if ($rightLogo)
                    <img src="{{ $rightLogo }}" alt="Logo Kanan" style="max-height: {{ $logoHeight }}; max-width: {{ $logoMaxWidth }}; width: auto; height: auto;">
                @endif
            </td>
        </tr>
    </table>

    {{-- Garis Ganda Resmi Kop Surat (Tipis di atas, Tebal di bawah) --}}
    <div style="border-top: 1px solid #000000; border-bottom: 3px solid #000000; height: 2px; margin-top: 3px;"></div>
</div>

@if (! empty($documentHeading))
    <div style="text-align: center; margin-bottom: {{ $isCompact ? '6px' : '10px' }}; line-height: 1.3;">
        <div style="font-size: {{ $isCompact ? '10px' : '12px' }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px;">
            {{ $documentHeading }}
        </div>
        @if (! empty($activeYear))
            <div style="font-size: {{ $isCompact ? '8.5px' : '10px' }}; font-weight: bold; text-transform: uppercase;">
                TAHUN PELAJARAN {{ $activeYear->name }} &mdash; SEMESTER {{ $semesterNum }} ({{ $semesterLabel }})
            </div>
        @endif
        @if (! empty($documentSubline))
            <div style="font-size: {{ $isCompact ? '8px' : '9.5px' }}; color: #374151;">
                {{ $documentSubline }}
            </div>
        @endif
    </div>
@endif
