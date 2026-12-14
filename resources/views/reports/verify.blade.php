<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keabsahan Dokumen — {{ $setting->name }}</title>
    <script>
        (() => {
            try {
                const stored = localStorage.getItem('lte-theme');
                const theme = (stored === 'dark' || stored === 'light')
                    ? stored
                    : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {}
        })();
    </script>
    @if (config('adminlte.school_favicon_url'))
        <link rel="icon" href="{{ config('adminlte.school_favicon_url') }}">
        <link rel="shortcut icon" href="{{ config('adminlte.school_favicon_url') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
</head>
<body class="bg-body-tertiary d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-sm" style="max-width: 520px; width: 100%;">
        <div class="card-body p-4 text-center">
            @if (config('adminlte.school_logo_url'))
                <img src="{{ config('adminlte.school_logo_url') }}" alt="{{ $setting->name }}" class="mb-3 rounded border p-1 bg-white" style="width: 64px; height: 64px; object-fit: contain;">
            @endif

            @if ($valid && $teacher)
                <div class="text-success mb-2"><i class="bi bi-patch-check-fill" style="font-size: 3rem;"></i></div>
                <h1 class="h4 fw-bold text-success mb-2">Dokumen Terverifikasi Resmi</h1>
                <p class="text-body-secondary small mb-4">Tanda tangan elektronik / QR Code ini sah dan diterbitkan oleh Sistem Informasi Jurnal Mengajar Guru.</p>

                <table class="table table-sm table-bordered text-start small mb-0">
                    <tr><th class="bg-body-tertiary" style="width: 38%;">Satuan Pendidikan</th><td>{{ $setting->name }} ({{ $setting->display_level }} — NPSN: {{ $setting->npsn ?? '-' }})</td></tr>
                    <tr><th class="bg-body-tertiary">Nama Guru</th><td class="fw-semibold">{{ $teacher->name }}</td></tr>
                    <tr><th class="bg-body-tertiary">NIP / NUPTK</th><td>{{ $teacher->nip ?? '-' }}</td></tr>
                    <tr><th class="bg-body-tertiary">Periode Jurnal</th><td>{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y') }}</td></tr>
                    <tr><th class="bg-body-tertiary">Penanda Tangan</th><td>{{ $setting->principal_name }}<br><span class="text-body-secondary">NIP. {{ $setting->principal_nip ?? '-' }}</span></td></tr>
                </table>
            @else
                <div class="text-danger mb-2"><i class="bi bi-x-octagon-fill" style="font-size: 3rem;"></i></div>
                <h1 class="h4 fw-bold text-danger mb-2">Tanda Tangan Tidak Valid</h1>
                <p class="text-body-secondary small mb-0">Kode verifikasi dokumen tidak dikenali atau telah dimodifikasi. Pastikan Anda memindai QR Code dari dokumen resmi {{ $setting->name }}.</p>
            @endif
        </div>
    </div>
</body>
</html>
