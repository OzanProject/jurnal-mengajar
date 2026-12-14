@extends('adminlte::page')

@section('title', 'Profil Sekolah & WhatsApp Gateway')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Profil Sekolah &amp; Konfigurasi WhatsApp Gateway</h1>
            <small class="text-muted">Kelola identitas satuan pendidikan, kop surat PDF 3-zona, branding web, zona waktu, dan integrasi WhatsApp.</small>
        </div>
        <button type="submit" form="schoolSettingsForm" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-save me-1"></i> Simpan Pengaturan
        </button>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    @php
        $previewAgencyLogoUrl = $setting->agency_logo_path ? asset('storage/'.$setting->agency_logo_path) : '';
        $previewSchoolLogoUrl = $setting->logo_path ? asset('storage/'.$setting->logo_path) : '';
        $previewRightLogoUrl = $setting->right_logo_path ? asset('storage/'.$setting->right_logo_path) : '';
        $previewSignatureUrl = $setting->principal_signature_path ? asset('storage/'.$setting->principal_signature_path) : '';
        $previewLeftLogoUrl = $previewAgencyLogoUrl !== '' ? $previewAgencyLogoUrl : $previewSchoolLogoUrl;
        $previewEffectiveRightLogoUrl = $previewRightLogoUrl !== '' ? $previewRightLogoUrl : ($previewAgencyLogoUrl !== '' ? $previewSchoolLogoUrl : '');

        $showCustomLevel = old('level', $setting->level?->value) === \App\Enums\SchoolLevel::Lainnya->value;
        $currentTz = (string) ($setting->timezone ?: config('app.timezone', 'Asia/Jakarta'));
        $isPresetTz = \App\Models\SchoolSetting::isPresetTimezone($currentTz);
        $selectedTzOption = old('timezone', $isPresetTz ? $currentTz : 'custom');
        $showCustomTz = $selectedTzOption === 'custom';
        $customTzValue = old('custom_timezone', $isPresetTz ? '' : $currentTz);
    @endphp

    {{-- Collapsible Live Official Paper Preview --}}
    <div class="card card-outline card-secondary shadow-sm mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <div class="d-flex align-items-center gap-2">
                <h3 class="card-title mb-0"><i class="bi bi-file-earmark-richtext me-1"></i> Pratinjau Kop Surat &amp; TTD Resmi PDF</h3>
                <span class="badge text-bg-secondary d-none d-sm-inline">Live Preview</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 ms-auto" data-bs-toggle="collapse" data-bs-target="#kopPreviewCollapse" aria-expanded="true">
                <i class="bi bi-eye me-1"></i> Tampil / Sembunyikan
            </button>
        </div>
        <div class="collapse show" id="kopPreviewCollapse">
            <div class="card-body bg-body-tertiary py-3">
                <div class="mx-auto p-3 p-md-4 rounded border shadow-sm" style="max-width: 820px; background: #ffffff; color: #000000; font-family: 'Times New Roman', Georgia, serif;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 15%; text-align: center; vertical-align: middle; padding-right: 6px;">
                                <img id="kopPreviewLeftLogo" src="{{ $previewLeftLogoUrl }}" alt="Logo Kiri" style="max-height: 68px; max-width: 80px; {{ $previewLeftLogoUrl === '' ? 'display: none;' : '' }}">
                            </td>
                            <td style="width: 70%; text-align: center; vertical-align: middle; line-height: 1.25;">
                                <div id="kopPreviewAgency" style="font-size: 15px; font-weight: bold; text-transform: uppercase;">
                                    @foreach (collect(preg_split('/\r\n|\r|\n|\|/', (string) old('agency_name', $setting->agency_name)) ?: [])->map(fn ($l) => trim($l))->filter() as $line)
                                        <div>{{ $line }}</div>
                                    @endforeach
                                </div>
                                <div id="kopPreviewSchool" style="font-size: 19px; font-weight: bold; text-transform: uppercase; margin-top: 1px;">
                                    {{ old('name', $setting->name) }}
                                </div>
                                <div id="kopPreviewAddress" style="font-size: 12px; margin-top: 2px;">
                                    @php $addrPrev = trim((string) old('address', $setting->address)); @endphp
                                    {{ $addrPrev !== '' ? (preg_match('/^alamat\s*:/i', $addrPrev) ? $addrPrev : 'Alamat : '.$addrPrev) : '' }}
                                </div>
                                <div id="kopPreviewMeta" style="font-size: 12px; margin-top: 1px;">
                                    @if (old('email', $setting->email))
                                        <span>E-mail : <span style="color: #0000ee; font-style: italic; text-decoration: underline;">{{ old('email', $setting->email) }}</span></span>
                                    @endif
                                    @if (old('phone', $setting->phone))
                                        <span style="{{ old('email', $setting->email) ? 'margin-left: 8px;' : '' }}">Telp. : {{ old('phone', $setting->phone) }}</span>
                                    @endif
                                    @if (old('npsn', $setting->npsn))
                                        <span style="{{ (old('email', $setting->email) || old('phone', $setting->phone)) ? 'margin-left: 8px;' : '' }}">NPSN : {{ old('npsn', $setting->npsn) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="width: 15%; text-align: center; vertical-align: middle; padding-left: 6px;">
                                <img id="kopPreviewRightLogo" src="{{ $previewEffectiveRightLogoUrl }}" alt="Logo Kanan" style="max-height: 68px; max-width: 80px; {{ $previewEffectiveRightLogoUrl === '' ? 'display: none;' : '' }}">
                            </td>
                        </tr>
                    </table>
                    <div style="border-top: 1px solid #000000; border-bottom: 3px solid #000000; height: 2px; margin-top: 6px;"></div>

                    <div style="border-top: 1px dashed #d1d5db; margin-top: 12px; padding-top: 10px; font-size: 11.5px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 50%; text-align: center; vertical-align: top;">
                                    <div>Mengetahui/Menyetujui,</div>
                                    <div style="font-weight: bold;">Kepala Sekolah</div>
                                    <div style="height: 36px; display: flex; align-items: center; justify-content: center; margin: 2px 0;">
                                        <img id="kopPreviewSignature" src="{{ $previewSignatureUrl }}" alt="TTD Kepsek" style="max-height: 34px; max-width: 120px; {{ $previewSignatureUrl === '' ? 'display: none;' : '' }}">
                                    </div>
                                    <div id="kopPreviewPrincipalName" style="font-weight: bold; text-decoration: underline;">{{ old('principal_name', $setting->principal_name) }}</div>
                                    <div id="kopPreviewPrincipalNip">NIP. {{ old('principal_nip', $setting->principal_nip) ?: '-' }}</div>
                                </td>
                                <td style="width: 50%; text-align: center; vertical-align: top;">
                                    <div id="kopPreviewCityDate">{{ old('city', $setting->city) ? old('city', $setting->city).', ' : '' }}{{ now()->translatedFormat('d F Y') }}</div>
                                    <div style="font-weight: bold;">PKS Kurikulum / Guru</div>
                                    <div style="height: 36px; margin: 2px 0;"></div>
                                    <div id="kopPreviewCurriculumName" style="font-weight: bold; text-decoration: underline;">{{ old('curriculum_head_name', $setting->curriculum_head_name) ?: '( ........................................ )' }}</div>
                                    <div id="kopPreviewCurriculumNip">{{ old('curriculum_head_nip', $setting->curriculum_head_nip) ? 'NIP/NUPTK. '.old('curriculum_head_nip', $setting->curriculum_head_nip) : '' }}</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form id="schoolSettingsForm" action="{{ route('admin.school-settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3 align-items-start">
            {{-- LEFT COLUMN (7): Identitas Sekolah + Aset Logo & Branding --}}
            <div class="col-lg-7 d-flex flex-column gap-3">
                {{-- Card 1: Identitas & Kontak Satuan Pendidikan --}}
                <div class="card card-outline card-primary shadow-sm mb-0">
                    <div class="card-header">
                        <h3 class="card-title"><i class="bi bi-building me-1"></i> Identitas &amp; Alamat Satuan Pendidikan</h3>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label fw-semibold small">Nama Resmi Sekolah <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="kopInputName" class="form-control" value="{{ old('name', $setting->name) }}" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold small">NPSN</label>
                                <input type="text" name="npsn" id="kopInputNpsn" class="form-control" placeholder="8 digit NPSN" value="{{ old('npsn', $setting->npsn) }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold small">Nama Pemda / Instansi (Baris Atas Kop Surat)</label>
                                <input type="text" name="agency_name" id="kopInputAgency" class="form-control" placeholder="Contoh: PEMERINTAH KABUPATEN CIANJUR" value="{{ old('agency_name', $setting->agency_name) }}">
                                <small class="text-muted">Gunakan tanda <code>|</code> untuk 2 baris, mis. <code>PEMERINTAH KABUPATEN CIANJUR | DINAS PENDIDIKAN</code>.</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Jenjang Pendidikan <span class="text-danger">*</span></label>
                                <select name="level" id="schoolLevelSelect" class="form-select" required>
                                    @foreach ($groupedLevels as $groupLabel => $groupItems)
                                        <optgroup label="{{ $groupLabel }}">
                                            @foreach ($groupItems as $level)
                                                <option value="{{ $level->value }}" @selected(old('level', $setting->level?->value) === $level->value)>
                                                    {{ $level->label() }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Kota / Kec. (Tempat &amp; Tanggal TTD)</label>
                                <input type="text" name="city" id="kopInputCity" class="form-control" placeholder="Contoh: Kadupandak" value="{{ old('city', $setting->city) }}">
                            </div>

                            <div class="col-12 {{ $showCustomLevel ? '' : 'd-none' }}" id="customLevelWrap">
                                <label class="form-label fw-semibold small">Nama Jenjang Pendidikan Kustom <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    name="custom_level"
                                    id="customLevelInput"
                                    class="form-control @error('custom_level') is-invalid @enderror"
                                    placeholder="Contoh: SDIT, SMPIT, Madrasah Diniyah, LKP/Kursus"
                                    value="{{ old('custom_level', $setting->custom_level) }}"
                                    maxlength="100"
                                    @required($showCustomLevel)
                                >
                                @error('custom_level')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold small">Alamat Lengkap (Baris Alamat Kop Surat)</label>
                                <textarea name="address" id="kopInputAddress" rows="2" class="form-control" placeholder="Contoh: Jalan Kebonkaret Rt.05 Rw.01 Desa Pasirdalem Kec.Kadupandak-Cianjur (43268)">{{ old('address', $setting->address) }}</textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">E-mail Resmi Sekolah</label>
                                <input type="email" name="email" id="kopInputEmail" class="form-control" placeholder="smpn4kadupandak@gmail.com" value="{{ old('email', $setting->email) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Telepon Sekolah (Opsional)</label>
                                <input type="text" name="phone" id="kopInputPhone" class="form-control" placeholder="(0263) 123456" value="{{ old('phone', $setting->phone) }}">
                            </div>

                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold small mb-0"><i class="bi bi-clock me-1 text-primary"></i> Zona Waktu Sekolah <span class="text-danger">*</span></label>
                                    <span class="badge text-bg-info font-monospace" id="schoolLiveClockBadge">
                                        {{ now($currentTz)->format('H:i:s') }} {{ $setting->timezone_label }}
                                    </span>
                                </div>
                                <select name="timezone" id="schoolTimezoneSelect" class="form-select @error('timezone') is-invalid @enderror" required>
                                    @foreach ($groupedTimezones as $tzGroupLabel => $tzItems)
                                        <optgroup label="{{ $tzGroupLabel }}">
                                            @foreach ($tzItems as $tzValue => $tzLabel)
                                                <option value="{{ $tzValue }}" @selected($selectedTzOption === $tzValue)>{{ $tzLabel }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                @error('timezone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 {{ $showCustomTz ? '' : 'd-none' }}" id="customTimezoneWrap">
                                <label class="form-label fw-semibold small">IANA Timezone Kustom <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    name="custom_timezone"
                                    id="customTimezoneInput"
                                    class="form-control @error('custom_timezone') is-invalid @enderror"
                                    placeholder="Contoh: Asia/Pontianak, Australia/Perth, Europe/London"
                                    value="{{ $customTzValue }}"
                                    maxlength="64"
                                    @required($showCustomTz)
                                >
                                @error('custom_timezone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Aset Kop Surat PDF & Branding Web (4 Neat Asset Cards) --}}
                <div class="card card-outline card-info shadow-sm mb-0">
                    <div class="card-header">
                        <h3 class="card-title"><i class="bi bi-images me-1"></i> Aset Kop Surat PDF &amp; Branding Web</h3>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            {{-- Asset 1: Logo Pemda --}}
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between bg-body-tertiary">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="fw-semibold small">Logo Pemda / Dinas</div>
                                                <small class="text-muted">Posisi sisi kiri kop surat PDF</small>
                                            </div>
                                            @if ($setting->agency_logo_path)
                                                <img id="thumbAgencyLogo" src="{{ asset('storage/'.$setting->agency_logo_path) }}" alt="Logo Pemda" class="rounded border bg-white p-1" style="width: 48px; height: 48px; object-fit: contain;">
                                            @else
                                                <div class="rounded border bg-body d-flex align-items-center justify-content-center text-muted" style="width: 48px; height: 48px;"><i class="bi bi-image"></i></div>
                                            @endif
                                        </div>
                                        <input type="file" name="agency_logo" id="kopInputAgencyLogo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                    </div>
                                    @if ($setting->agency_logo_path)
                                        <div class="form-check mt-2 pt-2 border-top">
                                            <input class="form-check-input" type="checkbox" name="remove_agency_logo" value="1" id="removeAgencyLogo">
                                            <label class="form-check-label small text-danger fw-semibold" for="removeAgencyLogo">
                                                <i class="bi bi-trash me-1"></i>Hapus logo ini
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Asset 2: Logo Sekolah --}}
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between bg-body-tertiary">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="fw-semibold small">Logo Sekolah</div>
                                                <small class="text-muted">Kanan kop PDF, Favicon, Sidebar &amp; Login</small>
                                            </div>
                                            @if ($setting->logo_path)
                                                <img id="thumbSchoolLogo" src="{{ asset('storage/'.$setting->logo_path) }}" alt="Logo Sekolah" class="rounded border bg-white p-1" style="width: 48px; height: 48px; object-fit: contain;">
                                            @else
                                                <div class="rounded border bg-body d-flex align-items-center justify-content-center text-muted" style="width: 48px; height: 48px;"><i class="bi bi-image"></i></div>
                                            @endif
                                        </div>
                                        <input type="file" name="logo" id="kopInputSchoolLogo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                    </div>
                                    @if ($setting->logo_path)
                                        <div class="form-check mt-2 pt-2 border-top">
                                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeSchoolLogo">
                                            <label class="form-check-label small text-danger fw-semibold" for="removeSchoolLogo">
                                                <i class="bi bi-trash me-1"></i>Hapus logo ini
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Asset 3: Logo Kanan Pengganti --}}
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between bg-body-tertiary">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="fw-semibold small">Logo Kanan Pengganti <span class="badge badge-neutral">Opsional</span></div>
                                                <small class="text-muted">Kosongkan agar otomatis pakai Logo Sekolah</small>
                                            </div>
                                            @if ($setting->right_logo_path)
                                                <img id="thumbRightLogo" src="{{ asset('storage/'.$setting->right_logo_path) }}" alt="Logo Kanan" class="rounded border bg-white p-1" style="width: 48px; height: 48px; object-fit: contain;">
                                            @else
                                                <div class="rounded border bg-body d-flex align-items-center justify-content-center text-muted" style="width: 48px; height: 48px;"><i class="bi bi-image"></i></div>
                                            @endif
                                        </div>
                                        <input type="file" name="right_logo" id="kopInputRightLogo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                    </div>
                                    @if ($setting->right_logo_path)
                                        <div class="form-check mt-2 pt-2 border-top">
                                            <input class="form-check-input" type="checkbox" name="remove_right_logo" value="1" id="removeRightLogo">
                                            <label class="form-check-label small text-danger fw-semibold" for="removeRightLogo">
                                                <i class="bi bi-trash me-1"></i>Hapus logo ini
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Asset 4: Scan TTD Kepsek --}}
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between bg-body-tertiary">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="fw-semibold small">Scan TTD Kepala Sekolah <span class="badge badge-neutral">Opsional</span></div>
                                                <small class="text-muted">PNG transparan disarankan untuk PDF</small>
                                            </div>
                                            @if ($setting->principal_signature_path)
                                                <img id="thumbSignature" src="{{ asset('storage/'.$setting->principal_signature_path) }}" alt="TTD Kepsek" class="rounded border bg-white p-1" style="width: 48px; height: 48px; object-fit: contain;">
                                            @else
                                                <div class="rounded border bg-body d-flex align-items-center justify-content-center text-muted" style="width: 48px; height: 48px;"><i class="bi bi-pen"></i></div>
                                            @endif
                                        </div>
                                        <input type="file" name="principal_signature" id="kopInputSignature" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                    </div>
                                    @if ($setting->principal_signature_path)
                                        <div class="form-check mt-2 pt-2 border-top">
                                            <input class="form-check-input" type="checkbox" name="remove_principal_signature" value="1" id="removeSignature">
                                            <label class="form-check-label small text-danger fw-semibold" for="removeSignature">
                                                <i class="bi bi-trash me-1"></i>Hapus scan TTD ini
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN (5): Pejabat Penanda Tangan + WhatsApp Gateway --}}
            <div class="col-lg-5 d-flex flex-column gap-3">
                {{-- Card 3: Pejabat Penanda Tangan Dokumen --}}
                <div class="card card-outline card-warning shadow-sm mb-0">
                    <div class="card-header">
                        <h3 class="card-title"><i class="bi bi-person-check me-1"></i> Pejabat Penanda Tangan Dokumen</h3>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nama Lengkap Kepala Sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="principal_name" id="kopInputPrincipalName" class="form-control" value="{{ old('principal_name', $setting->principal_name) }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">NIP Kepala Sekolah</label>
                                <input type="text" name="principal_nip" id="kopInputPrincipalNip" class="form-control" value="{{ old('principal_nip', $setting->principal_nip) }}">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">No. WA Kepala Sekolah</label>
                                <input type="text" name="principal_phone" class="form-control" placeholder="628xxxxxxxxxx" value="{{ old('principal_phone', $setting->principal_phone) }}">
                            </div>
                        </div>
                        <hr class="my-3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nama PKS Kurikulum / Wakasek</label>
                            <input type="text" name="curriculum_head_name" id="kopInputCurriculumName" class="form-control" placeholder="Contoh: Dian Ardiansyah, S.Kom" value="{{ old('curriculum_head_name', $setting->curriculum_head_name) }}">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small">NIP / NUPTK PKS Kurikulum</label>
                            <input type="text" name="curriculum_head_nip" id="kopInputCurriculumNip" class="form-control" placeholder="NIP / NUPTK" value="{{ old('curriculum_head_nip', $setting->curriculum_head_nip) }}">
                        </div>
                    </div>
                </div>

                {{-- Card 4: Konfigurasi WhatsApp Gateway --}}
                <div class="card card-outline card-success shadow-sm mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="bi bi-whatsapp me-1"></i> Konfigurasi WhatsApp Gateway</h3>
                        <span class="badge {{ $setting->wa_enabled ? 'text-bg-success' : 'text-bg-secondary' }} ms-auto">
                            {{ $setting->wa_enabled ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3 p-2 ps-5 rounded border bg-body-tertiary">
                            <input class="form-check-input" type="checkbox" role="switch" id="wa_enabled" name="wa_enabled" value="1" @checked(old('wa_enabled', $setting->wa_enabled))>
                            <label class="form-check-label fw-semibold small" for="wa_enabled">Aktifkan Otomasi Notifikasi WhatsApp Global</label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Penyedia Gateway</label>
                            <select name="wa_provider" class="form-select" required>
                                @foreach ($providers as $provider)
                                    <option value="{{ $provider->value }}" @selected(old('wa_provider', $setting->wa_provider?->value) === $provider->value)>{{ $provider->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">API Endpoint URL</label>
                            <input type="url" name="wa_gateway_url" class="form-control" placeholder="https://api.fonnte.com/send" value="{{ old('wa_gateway_url', $setting->wa_gateway_url) }}">
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold small mb-0">API Token (Terenkripsi)</label>
                                <span class="badge {{ $setting->effectiveApiToken() !== '' ? 'text-bg-success' : 'badge-neutral' }}">
                                    {{ $setting->effectiveApiToken() !== '' ? 'Terkonfigurasi' : 'Belum diisi' }}
                                </span>
                            </div>
                            <input type="password" name="wa_api_token" class="form-control" placeholder="{{ $setting->wa_api_token ? '•••••••• (kosongkan jika tetap)' : 'Masukkan API Token Gateway' }}" autocomplete="new-password">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Pengingat Guru (<span class="js-tz-abbr">{{ $setting->timezone_label }}</span>)</label>
                                <input type="time" name="wa_reminder_time" class="form-control" value="{{ old('wa_reminder_time', substr((string) $setting->wa_reminder_time, 0, 5)) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Ringkasan Kepsek (<span class="js-tz-abbr">{{ $setting->timezone_label }}</span>)</label>
                                <input type="time" name="wa_digest_time" class="form-control" value="{{ old('wa_digest_time', substr((string) $setting->wa_digest_time, 0, 5)) }}" required>
                            </div>
                        </div>

                        <hr class="my-3">

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="wa_alpa_alert_enabled" name="wa_alpa_alert_enabled" value="1" @checked(old('wa_alpa_alert_enabled', $setting->wa_alpa_alert_enabled))>
                            <label class="form-check-label small" for="wa_alpa_alert_enabled">Peringatan Siswa Alpa ke Wali Kelas</label>
                        </div>

                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="wa_notify_parent" name="wa_notify_parent" value="1" @checked(old('wa_notify_parent', $setting->wa_notify_parent))>
                            <label class="form-check-label small" for="wa_notify_parent">Teruskan Peringatan Alpa ke WA Orang Tua / Wali</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Unified Bottom Save Bar --}}
        <div class="card shadow-sm mt-3 mb-3">
            <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>Perubahan identitas, kop surat, logo, zona waktu, dan konfigurasi WA akan langsung diterapkan setelah disimpan.
                </small>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i> Simpan Semua Pengaturan
                </button>
            </div>
        </div>
    </form>

    {{-- Separate Clean Card: Uji Koneksi WA --}}
    <div class="card card-outline card-info shadow-sm">
        <div class="card-body py-3">
            <form action="{{ route('admin.school-settings.test-wa') }}" method="POST" class="row g-2 align-items-center">
                @csrf
                <div class="col-md-4">
                    <div class="fw-semibold small"><i class="bi bi-send-check text-info me-1"></i> Uji Koneksi WhatsApp Gateway</div>
                    <small class="text-muted">Kirim pesan uji coba untuk memastikan token &amp; endpoint aktif.</small>
                </div>
                <div class="col-md-5">
                    <input type="text" name="test_phone" class="form-control form-control-sm" placeholder="Nomor WA tujuan tes (0812xxxx / 62812xxxx)" value="{{ $setting->principal_phone }}" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-info text-white w-100">
                        <i class="bi bi-send me-1"></i> Kirim Pesan Tes WA
                    </button>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const levelSelect = document.getElementById('schoolLevelSelect');
    const customWrap = document.getElementById('customLevelWrap');
    const customInput = document.getElementById('customLevelInput');
    const customValue = @json(\App\Enums\SchoolLevel::Lainnya->value);

    function toggleCustomLevel() {
        const isCustom = levelSelect.value === customValue;
        customWrap.classList.toggle('d-none', !isCustom);
        customInput.required = isCustom;
        if (isCustom && !customInput.value) {
            customInput.focus();
        }
    }

    if (levelSelect) {
        levelSelect.addEventListener('change', toggleCustomLevel);
        toggleCustomLevel();
    }

    // Zona Waktu Sekolah + Live Clock Preview
    const tzSelect = document.getElementById('schoolTimezoneSelect');
    const customTzWrap = document.getElementById('customTimezoneWrap');
    const customTzInput = document.getElementById('customTimezoneInput');
    const liveClockBadge = document.getElementById('schoolLiveClockBadge');
    const tzAbbrEls = document.querySelectorAll('.js-tz-abbr');

    function resolveSelectedTimezone() {
        if (!tzSelect) return 'Asia/Jakarta';
        if (tzSelect.value === 'custom') {
            return (customTzInput && customTzInput.value.trim()) || 'Asia/Jakarta';
        }
        return tzSelect.value || 'Asia/Jakarta';
    }

    function resolveTzLabel(tz) {
        if (tz === 'Asia/Jakarta' || tz === 'Asia/Pontianak') return 'WIB';
        if (tz === 'Asia/Makassar') return 'WITA';
        if (tz === 'Asia/Jayapura') return 'WIT';
        try {
            const parts = new Intl.DateTimeFormat('en-US', { timeZone: tz, timeZoneName: 'short' }).formatToParts(new Date());
            const tzPart = parts.find(p => p.type === 'timeZoneName');
            return tzPart ? tzPart.value : tz;
        } catch (e) {
            return tz;
        }
    }

    function updateLiveClock() {
        const tz = resolveSelectedTimezone();
        const abbr = resolveTzLabel(tz);
        tzAbbrEls.forEach(el => { el.textContent = abbr; });
        if (!liveClockBadge) return;
        try {
            const timeStr = new Intl.DateTimeFormat('id-ID', {
                timeZone: tz,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            }).format(new Date()).replace(/\./g, ':');
            liveClockBadge.textContent = timeStr + ' ' + abbr;
            liveClockBadge.classList.remove('text-bg-danger');
            liveClockBadge.classList.add('text-bg-info');
        } catch (e) {
            liveClockBadge.textContent = 'Timezone tidak valid';
            liveClockBadge.classList.remove('text-bg-info');
            liveClockBadge.classList.add('text-bg-danger');
        }
    }

    function toggleCustomTimezone() {
        if (!tzSelect || !customTzWrap || !customTzInput) return;
        const isCustom = tzSelect.value === 'custom';
        customTzWrap.classList.toggle('d-none', !isCustom);
        customTzInput.required = isCustom;
        if (isCustom && !customTzInput.value) {
            customTzInput.focus();
        }
        updateLiveClock();
    }

    if (tzSelect) {
        tzSelect.addEventListener('change', toggleCustomTimezone);
        if (customTzInput) {
            customTzInput.addEventListener('input', updateLiveClock);
        }
        toggleCustomTimezone();
        setInterval(updateLiveClock, 1000);
    }

    // Live Preview Kop Surat & TTD
    const kopAgency = document.getElementById('kopInputAgency');
    const kopName = document.getElementById('kopInputName');
    const kopAddress = document.getElementById('kopInputAddress');
    const kopEmail = document.getElementById('kopInputEmail');
    const kopPhone = document.getElementById('kopInputPhone');
    const kopNpsn = document.getElementById('kopInputNpsn');
    const kopCity = document.getElementById('kopInputCity');
    const kopPrincipalName = document.getElementById('kopInputPrincipalName');
    const kopPrincipalNip = document.getElementById('kopInputPrincipalNip');
    const kopCurriculumName = document.getElementById('kopInputCurriculumName');
    const kopCurriculumNip = document.getElementById('kopInputCurriculumNip');

    const prevAgency = document.getElementById('kopPreviewAgency');
    const prevSchool = document.getElementById('kopPreviewSchool');
    const prevAddress = document.getElementById('kopPreviewAddress');
    const prevMeta = document.getElementById('kopPreviewMeta');
    const prevLeftImg = document.getElementById('kopPreviewLeftLogo');
    const prevRightImg = document.getElementById('kopPreviewRightLogo');
    const prevSigImg = document.getElementById('kopPreviewSignature');
    const prevCityDate = document.getElementById('kopPreviewCityDate');
    const prevPrincipalName = document.getElementById('kopPreviewPrincipalName');
    const prevPrincipalNip = document.getElementById('kopPreviewPrincipalNip');
    const prevCurriculumName = document.getElementById('kopPreviewCurriculumName');
    const prevCurriculumNip = document.getElementById('kopPreviewCurriculumNip');
    const todayFormatted = @json(now()->translatedFormat('d F Y'));

    let agencyLogoSrc = @json($previewAgencyLogoUrl);
    let schoolLogoSrc = @json($previewSchoolLogoUrl);
    let rightLogoSrc = @json($previewRightLogoUrl);
    let signatureSrc = @json($previewSignatureUrl);

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function updateKopTextPreview() {
        if (prevAgency && kopAgency) {
            const lines = kopAgency.value.split(/[\r\n|]+/).map(s => s.trim()).filter(Boolean);
            prevAgency.innerHTML = lines.map(l => '<div>' + escapeHtml(l) + '</div>').join('');
        }
        if (prevSchool && kopName) {
            prevSchool.textContent = kopName.value.trim();
        }
        if (prevAddress && kopAddress) {
            const addr = kopAddress.value.trim();
            prevAddress.textContent = addr ? (/^alamat\s*:/i.test(addr) ? addr : 'Alamat : ' + addr) : '';
        }
        if (prevMeta) {
            const parts = [];
            const emailVal = kopEmail ? kopEmail.value.trim() : '';
            const phoneVal = kopPhone ? kopPhone.value.trim() : '';
            const npsnVal = kopNpsn ? kopNpsn.value.trim() : '';
            if (emailVal) {
                parts.push('<span>E-mail : <span style="color:#0000ee;font-style:italic;text-decoration:underline;">' + escapeHtml(emailVal) + '</span></span>');
            }
            if (phoneVal) {
                parts.push('<span>Telp. : ' + escapeHtml(phoneVal) + '</span>');
            }
            if (npsnVal) {
                parts.push('<span>NPSN : ' + escapeHtml(npsnVal) + '</span>');
            }
            prevMeta.innerHTML = parts.join('<span style="margin-left:8px;"></span>');
        }
        if (prevCityDate && kopCity) {
            const cityVal = kopCity.value.trim();
            prevCityDate.textContent = (cityVal ? cityVal + ', ' : '') + todayFormatted;
        }
        if (prevPrincipalName && kopPrincipalName) {
            prevPrincipalName.textContent = kopPrincipalName.value.trim();
        }
        if (prevPrincipalNip && kopPrincipalNip) {
            prevPrincipalNip.textContent = 'NIP. ' + (kopPrincipalNip.value.trim() || '-');
        }
        if (prevCurriculumName && kopCurriculumName) {
            prevCurriculumName.textContent = kopCurriculumName.value.trim() || '( ........................................ )';
        }
        if (prevCurriculumNip && kopCurriculumNip) {
            const cNip = kopCurriculumNip.value.trim();
            prevCurriculumNip.textContent = cNip ? 'NIP/NUPTK. ' + cNip : '';
        }
    }

    function updateKopLogoPreview() {
        const leftSrc = agencyLogoSrc || schoolLogoSrc;
        const rightSrc = rightLogoSrc || (agencyLogoSrc ? schoolLogoSrc : '');
        if (prevLeftImg) {
            prevLeftImg.src = leftSrc;
            prevLeftImg.style.display = leftSrc ? '' : 'none';
        }
        if (prevRightImg) {
            prevRightImg.src = rightSrc;
            prevRightImg.style.display = rightSrc ? '' : 'none';
        }
        if (prevSigImg) {
            prevSigImg.src = signatureSrc;
            prevSigImg.style.display = signatureSrc ? '' : 'none';
        }
    }

    [kopAgency, kopName, kopAddress, kopEmail, kopPhone, kopNpsn, kopCity, kopPrincipalName, kopPrincipalNip, kopCurriculumName, kopCurriculumNip].forEach(el => {
        if (el) {
            el.addEventListener('input', updateKopTextPreview);
        }
    });

    function bindLogoPreview(inputId, removeId, thumbId, originalUrl, setter) {
        const input = document.getElementById(inputId);
        const removeCb = document.getElementById(removeId);
        const thumb = document.getElementById(thumbId);

        if (input) {
            input.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) return;
                if (removeCb) removeCb.checked = false;
                if (thumb) thumb.style.opacity = '1';
                const reader = new FileReader();
                reader.onload = function (e) {
                    if (setter) setter(String(e.target.result || ''));
                    updateKopLogoPreview();
                };
                reader.readAsDataURL(file);
            });
        }

        if (removeCb) {
            removeCb.addEventListener('change', function () {
                if (thumb) thumb.style.opacity = removeCb.checked ? '0.25' : '1';
                if (setter) {
                    setter(removeCb.checked ? '' : originalUrl);
                    updateKopLogoPreview();
                }
            });
        }
    }

    const origAgencyLogo = agencyLogoSrc;
    const origSchoolLogo = schoolLogoSrc;
    const origRightLogo = rightLogoSrc;
    const origSignature = signatureSrc;

    bindLogoPreview('kopInputAgencyLogo', 'removeAgencyLogo', 'thumbAgencyLogo', origAgencyLogo, v => { agencyLogoSrc = v; });
    bindLogoPreview('kopInputSchoolLogo', 'removeSchoolLogo', 'thumbSchoolLogo', origSchoolLogo, v => { schoolLogoSrc = v; });
    bindLogoPreview('kopInputRightLogo', 'removeRightLogo', 'thumbRightLogo', origRightLogo, v => { rightLogoSrc = v; });
    bindLogoPreview('kopInputSignature', 'removeSignature', 'thumbSignature', origSignature, v => { signatureSrc = v; });
});
</script>
@stop
