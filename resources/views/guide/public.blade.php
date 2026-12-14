<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Penggunaan Aplikasi — {{ $branding['school_name'] }}</title>
    @if (! empty($branding['favicon_url']))
        <link rel="icon" href="{{ $branding['favicon_url'] }}">
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <style>
        :root {
            --guide-hero-bg: linear-gradient(135deg, #0b1f44 0%, #123466 55%, #0f4c81 100%);
        }
        body {
            background-color: var(--bs-tertiary-bg);
            scroll-behavior: smooth;
        }
        .guide-navbar {
            backdrop-filter: blur(10px);
            background-color: rgba(var(--bs-body-bg-rgb), 0.92);
            border-bottom: 1px solid var(--bs-border-color);
        }
        .guide-hero {
            background: var(--guide-hero-bg);
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .guide-hero::after {
            content: '';
            position: absolute;
            top: -120px;
            right: -90px;
            width: 360px;
            height: 360px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.25) 0%, rgba(56, 189, 248, 0) 70%);
            pointer-events: none;
        }
        .hero-logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 12px;
            padding: 5px;
        }
        .workflow-card {
            border: 1px solid var(--bs-border-color);
            border-radius: 0.75rem;
            background: var(--bs-body-bg);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .workflow-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1.25rem rgba(0, 0, 0, 0.08);
        }
        .wf-badge {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.9rem;
        }
        .guide-menu-card {
            border: 1px solid var(--bs-border-color);
            border-radius: 0.85rem;
            background: var(--bs-body-bg);
            overflow: hidden;
            transition: box-shadow 0.18s ease, transform 0.15s ease;
        }
        .guide-menu-card:hover {
            box-shadow: 0 0.6rem 1.5rem rgba(15, 23, 42, 0.09);
        }
        .browser-frame {
            border: 1px solid var(--bs-border-color);
            border-radius: 0.6rem;
            overflow: hidden;
            background: var(--bs-tertiary-bg);
        }
        .browser-topbar {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            background: var(--bs-secondary-bg);
            border-bottom: 1px solid var(--bs-border-color);
            font-size: 0.75rem;
        }
        .browser-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
        }
        .shot-trigger {
            cursor: zoom-in;
            position: relative;
            display: block;
            overflow: hidden;
            background: #ffffff;
        }
        .shot-trigger img {
            width: 100%;
            height: auto;
            display: block;
            transition: transform 0.2s ease;
        }
        .shot-trigger:hover img {
            transform: scale(1.015);
        }
        .shot-zoom-hint {
            position: absolute;
            right: 10px;
            bottom: 10px;
            background: rgba(15, 23, 42, 0.78);
            color: #ffffff;
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 999px;
            backdrop-filter: blur(4px);
        }
        .chapter-heading {
            border-left: 4px solid var(--bs-primary);
            padding-left: 0.85rem;
        }
        .tip-callout {
            background: var(--bs-warning-bg-subtle);
            color: var(--bs-warning-text-emphasis);
            border-left: 3px solid var(--bs-warning);
            border-radius: 0 0.45rem 0.45rem 0;
            padding: 0.55rem 0.75rem;
            font-size: 0.84rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg sticky-top guide-navbar py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('guide.public') }}">
                @if (! empty($branding['logo_url']))
                    <img src="{{ $branding['logo_url'] }}" alt="Logo" width="32" height="32" class="rounded" style="object-fit: contain;">
                @else
                    <i class="bi bi-journal-bookmark-fill text-primary fs-4"></i>
                @endif
                <span class="small text-truncate" style="max-width: 240px;">{{ $branding['school_name'] }}</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#guideNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="guideNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 small fw-semibold">
                    <li class="nav-item"><a class="nav-link" href="#alur-kerja">Alur Kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="#panduan-menu">Panduan 27 Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="#faq">FAQ &amp; Bantuan</a></li>
                </ul>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="guideThemeToggle" title="Ganti Tema Terang / Gelap">
                        <i class="bi bi-moon-stars" id="guideThemeIcon"></i>
                    </button>
                    @if ($hasPublicPdf)
                        <a href="{{ route('guide.pdf') }}" target="_blank" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                        </a>
                    @endif
                    @auth
                        <a href="{{ route('home') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard Saya
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Aplikasi
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <header class="guide-hero py-5">
        <div class="container position-relative" style="z-index: 2;">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if (! empty($branding['logo_url']))
                            <img src="{{ $branding['logo_url'] }}" alt="Logo Sekolah" class="hero-logo shadow-sm">
                        @endif
                        <div>
                            @if ($setting->agency_name)
                                <div class="small text-uppercase text-info fw-semibold" style="letter-spacing: 0.08em;">{{ str_replace('|', ' — ', $setting->agency_name) }}</div>
                            @endif
                            <div class="fw-bold fs-5">{{ $branding['school_name'] }}</div>
                        </div>
                    </div>

                    <span class="badge rounded-pill text-bg-warning text-dark mb-2 px-3 py-2 fw-semibold">
                        <i class="bi bi-book-half me-1"></i> Panduan Resmi Pengguna (Publik)
                    </span>
                    <h1 class="display-6 fw-bold mb-2">Cara Penggunaan Aplikasi Jurnal Mengajar &amp; Ekstrakurikuler</h1>
                    <p class="lead fs-6 text-white-50 mb-4">
                        Panduan visual lengkap 27 menu aplikasi untuk <strong>Guru</strong>, <strong>Pembina Ekstrakurikuler</strong>, <strong>Kepala Sekolah</strong>, dan <strong>Admin/Kurikulum</strong>. Mudah diikuti melalui HP maupun komputer.
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        @if ($hasPublicPdf)
                            <a href="{{ route('guide.pdf') }}" target="_blank" class="btn btn-warning fw-semibold px-3">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Buka / Unduh Handbook PDF (Publik)
                            </a>
                        @endif
                        <a href="#panduan-menu" class="btn btn-outline-light fw-semibold px-3">
                            <i class="bi bi-grid-3x3-gap me-1"></i> Jelajahi 27 Menu
                        </a>
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-light text-primary fw-semibold px-3">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Login Sekarang
                            </a>
                        @endguest
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-lg bg-white text-dark">
                        <div class="card-body p-3">
                            <div class="small fw-bold text-primary text-uppercase mb-2">
                                <i class="bi bi-search me-1"></i> Cari Panduan Cepat
                            </div>
                            <div class="input-group input-group-sm mb-3">
                                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                                <input type="text" id="guideSearchInput" class="form-control" placeholder="Ketik: jadwal, absensi, ekskul, bolos, PDF...">
                                <button type="button" class="btn btn-outline-secondary" id="guideSearchClear" title="Hapus pencarian">&times;</button>
                            </div>
                            <div class="row g-2 text-center small">
                                <div class="col-4">
                                    <div class="p-2 rounded bg-light border">
                                        <div class="fw-bold fs-5 text-primary">4</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Peran Akses</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 rounded bg-light border">
                                        <div class="fw-bold fs-5 text-success">27</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Menu Visual</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 rounded bg-light border">
                                        <div class="fw-bold fs-5 text-warning-emphasis">&lt;2 mnt</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Isi Jurnal</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="container py-4">
        {{-- Alur Kerja 5 Langkah --}}
        <section id="alur-kerja" class="mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
                <div>
                    <span class="text-primary small fw-bold text-uppercase">Ringkasan Alur</span>
                    <h2 class="h4 fw-bold mb-0">5 Langkah Mudah Menggunakan Aplikasi</h2>
                </div>
            </div>

            <div class="row g-3">
                @php
                    $workflow = [
                        ['1', 'primary', 'Persiapan Data Master', 'Admin mengatur Profil Sekolah, Jam & Istirahat, Data Guru, Siswa, Kelas, Jadwal Blok, dan Ekskul.'],
                        ['2', 'info', 'Login Sesuai Peran', 'Guru, Pembina, Kepala Sekolah, dan Admin masuk menggunakan email & sandi resmi masing-masing.'],
                        ['3', 'success', 'Isi Jurnal (< 2 Menit)', 'Guru & Pembina klik jadwal hari ini, isi materi + klik siswa tidak hadir saja, lalu kirim.'],
                        ['4', 'warning', 'Monitoring & Supervisi', 'Kepala Sekolah memantau KBM secara real-time serta memverifikasi atau memberi catatan revisi jurnal.'],
                        ['5', 'danger', 'Cetak Laporan Resmi', 'Unduh PDF ber-Kop Surat & QR Code atau Excel Kepatuhan Guru, Siswa Sering Bolos, dan Rapor Ekskul.'],
                    ];
                @endphp
                @foreach ($workflow as [$num, $color, $title, $desc])
                    <div class="col-sm-6 col-lg">
                        <div class="workflow-card p-3 h-100">
                            <span class="wf-badge text-bg-{{ $color }} mb-2">{{ $num }}</span>
                            <h3 class="h6 fw-bold mb-1">{{ $title }}</h3>
                            <p class="small text-muted mb-0">{{ $desc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Filter & Galeri 27 Menu --}}
        <section id="panduan-menu" class="mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <span class="text-primary small fw-bold text-uppercase">Panduan Visual Lengkap</span>
                    <h2 class="h4 fw-bold mb-0">Tampilan &amp; Cara Pakai Setiap Menu</h2>
                </div>
                <div class="d-flex flex-wrap gap-1" role="group" aria-label="Filter Peran Panduan">
                    <button type="button" class="btn btn-sm btn-primary" data-role-filter="all">Semua Menu (27)</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-role-filter="umum">Login (1)</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-role-filter="guru">Guru &amp; Pembina (5)</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-role-filter="kepsek">Kepala Sekolah &amp; Laporan (4)</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-role-filter="admin">Admin / Kurikulum (17)</button>
                </div>
            </div>

            <div class="alert alert-info py-2 px-3 small d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                <span><i class="bi bi-zoom-in me-1"></i> <strong>Tips:</strong> Klik pada gambar tangkapan layar mana pun untuk memperbesar tampilan menu secara penuh.</span>
                <span class="badge text-bg-light border text-body" id="guideMatchCounter">Menampilkan 27 menu</span>
            </div>

            <div id="guideEmptyState" class="alert alert-warning text-center py-4 d-none">
                <i class="bi bi-search fs-3 d-block mb-2"></i>
                Tidak ditemukan panduan menu yang cocok dengan kata kunci pencarian Anda.
            </div>

            @foreach ($chapters as $chapter)
                <div class="guide-chapter-section mb-5" data-chapter-role="{{ $chapter['role_key'] }}">
                    <div class="chapter-heading mb-3">
                        <span class="badge {{ $chapter['badge_class'] }} mb-1">{{ $chapter['roman'] }}</span>
                        <h3 class="h5 fw-bold mb-1">{{ $chapter['title'] }}</h3>
                        <p class="small text-muted mb-0">{{ $chapter['intro'] }}</p>
                    </div>

                    <div class="row g-4">
                        @foreach ($chapter['items'] as $item)
                            @php
                                $shotUrl = asset('storage/guide/shots/'.$item['shot']);
                                $searchBlob = strtolower($item['num'].' '.$item['name'].' '.$item['role'].' '.$item['url'].' '.$item['purpose'].' '.implode(' ', $item['steps']).' '.$item['tip']);
                            @endphp
                            <div class="col-12 col-lg-6 guide-item-col"
                                data-item-role="{{ $item['role_key'] }}"
                                data-search="{{ $searchBlob }}">
                                <article class="guide-menu-card h-100 d-flex flex-column">
                                    <div class="p-3 border-bottom d-flex justify-content-between align-items-start gap-2">
                                        <div class="d-flex align-items-start gap-2">
                                            <span class="badge text-bg-primary fs-6">{{ $item['num'] }}</span>
                                            <div>
                                                <h4 class="h6 fw-bold mb-0">{{ $item['name'] }}</h4>
                                                <code class="small text-muted">{{ $item['url'] }}</code>
                                            </div>
                                        </div>
                                        <span class="badge {{ $chapter['badge_class'] }} text-nowrap">{{ $item['role'] }}</span>
                                    </div>

                                    <div class="p-3 pb-2">
                                        <div class="browser-frame">
                                            <div class="browser-topbar">
                                                <span class="browser-dot bg-danger"></span>
                                                <span class="browser-dot bg-warning"></span>
                                                <span class="browser-dot bg-success"></span>
                                                <span class="ms-2 text-muted text-truncate font-monospace">{{ $item['url'] }}</span>
                                            </div>
                                            <a href="{{ $shotUrl }}"
                                                class="shot-trigger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#guideZoomModal"
                                                data-zoom-src="{{ $shotUrl }}"
                                                data-zoom-title="{{ $item['num'] }}. {{ $item['name'] }}">
                                                <img src="{{ $shotUrl }}" alt="{{ $item['name'] }}" loading="lazy">
                                                <span class="shot-zoom-hint"><i class="bi bi-arrows-fullscreen me-1"></i>Perbesar</span>
                                            </a>
                                        </div>
                                    </div>

                                    <div class="p-3 pt-2 flex-grow-1 d-flex flex-column justify-content-between gap-2">
                                        <div>
                                            <div class="small fw-bold text-primary text-uppercase mb-1">Fungsi Utama</div>
                                            <p class="small text-body-secondary mb-2">{{ $item['purpose'] }}</p>

                                            <div class="small fw-bold text-primary text-uppercase mb-1">Langkah Penggunaan</div>
                                            <ol class="small text-body-secondary ps-3 mb-2">
                                                @foreach ($item['steps'] as $step)
                                                    <li class="mb-1">{{ $step }}</li>
                                                @endforeach
                                            </ol>
                                        </div>

                                        <div class="tip-callout">
                                            <i class="bi bi-lightbulb-fill me-1"></i><strong>Best Practice:</strong> {{ $item['tip'] }}
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        {{-- FAQ & Bantuan --}}
        <section id="faq" class="mb-4">
            <div class="row g-4 align-items-start">
                <div class="col-lg-8">
                    <span class="text-primary small fw-bold text-uppercase">Tanya Jawab</span>
                    <h2 class="h4 fw-bold mb-3">Pertanyaan yang Sering Diajukan (FAQ)</h2>
                    <div class="accordion shadow-sm" id="guideFaqAccordion">
                        @foreach ($faqs as $idx => $faq)
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button {{ $idx === 0 ? '' : 'collapsed' }} fw-semibold small"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faqCollapse{{ $idx }}">
                                        {{ $faq['question'] }}
                                    </button>
                                </h3>
                                <div id="faqCollapse{{ $idx }}"
                                    class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}"
                                    data-bs-parent="#guideFaqAccordion">
                                    <div class="accordion-body small text-body-secondary">
                                        {{ $faq['answer'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mt-lg-4">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-headset fs-4 text-primary"></i>
                                <h3 class="h6 fw-bold mb-0">Butuh Bantuan Teknis?</h3>
                            </div>
                            <p class="small text-muted mb-3">
                                Untuk permintaan akun baru, lupa kata sandi, perubahan jadwal mengajar, atau kendala akses, silakan hubungi <strong>Admin / Wakasek Kurikulum {{ $branding['school_name'] }}</strong>.
                            </p>
                            @if ($setting->email)
                                <div class="small mb-2">
                                    <i class="bi bi-envelope text-primary me-2"></i>{{ $setting->email }}
                                </div>
                            @endif
                            <div class="small text-muted mb-3">
                                <i class="bi bi-geo-alt text-primary me-2"></i>Jl. Kebonkaret Ds. Pasirdalem, Cianjur, Jawa Barat
                            </div>
                            <div class="d-grid gap-2">
                                @if ($hasPublicPdf)
                                    <a href="{{ route('guide.pdf') }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> Unduh Buku Panduan PDF
                                    </a>
                                @endif
                                <a href="{{ Auth::check() ? route('home') : route('login') }}" class="btn btn-primary btn-sm fw-semibold">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> {{ Auth::check() ? 'Kembali ke Dashboard' : 'Masuk ke Aplikasi' }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-top py-3 bg-body">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <div>&copy; {{ date('Y') }} <strong>{{ $branding['school_name'] }}</strong> — Sistem Informasi Jurnal Mengajar &amp; Ekstrakurikuler Digital</div>
            <div>Panduan Resmi Pengguna (Edisi Publik)</div>
        </div>
    </footer>

    {{-- Lightbox Modal untuk Perbesar Screenshot --}}
    <div class="modal fade" id="guideZoomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title fs-6 fw-bold" id="guideZoomTitle">Pratinjau Tampilan Menu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-2 bg-body-tertiary text-center">
                    <img id="guideZoomImg" src="" alt="Pratinjau Menu" class="img-fluid rounded border shadow-sm">
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Theme toggle (synced with AdminLTE theme key)
            const htmlEl = document.documentElement;
            const themeBtn = document.getElementById('guideThemeToggle');
            const themeIcon = document.getElementById('guideThemeIcon');
            const savedTheme = localStorage.getItem('theme') || 'light';

            function applyTheme(theme) {
                htmlEl.setAttribute('data-bs-theme', theme);
                localStorage.setItem('theme', theme);
                if (themeIcon) {
                    themeIcon.className = theme === 'dark' ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars';
                }
            }
            applyTheme(savedTheme);

            if (themeBtn) {
                themeBtn.addEventListener('click', function () {
                    applyTheme(htmlEl.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
                });
            }

            // Lightbox modal
            const zoomModal = document.getElementById('guideZoomModal');
            if (zoomModal) {
                zoomModal.addEventListener('show.bs.modal', function (event) {
                    const trigger = event.relatedTarget;
                    if (!trigger) return;
                    document.getElementById('guideZoomImg').src = trigger.dataset.zoomSrc || '';
                    document.getElementById('guideZoomTitle').textContent = trigger.dataset.zoomTitle || 'Pratinjau Menu';
                });
            }

            // Role filter + Live search
            const roleBtns = document.querySelectorAll('[data-role-filter]');
            const itemCols = document.querySelectorAll('.guide-item-col');
            const chapterSections = document.querySelectorAll('.guide-chapter-section');
            const searchInput = document.getElementById('guideSearchInput');
            const searchClear = document.getElementById('guideSearchClear');
            const counterEl = document.getElementById('guideMatchCounter');
            const emptyState = document.getElementById('guideEmptyState');

            let activeRole = 'all';

            function filterGuide() {
                const q = (searchInput?.value || '').trim().toLowerCase();
                let visibleCount = 0;

                itemCols.forEach(function (col) {
                    const roleMatch = activeRole === 'all' || col.dataset.itemRole === activeRole;
                    const textMatch = q === '' || (col.dataset.search || '').includes(q);
                    const show = roleMatch && textMatch;
                    col.classList.toggle('d-none', !show);
                    if (show) visibleCount++;
                });

                chapterSections.forEach(function (sec) {
                    const hasVisible = sec.querySelector('.guide-item-col:not(.d-none)') !== null;
                    sec.classList.toggle('d-none', !hasVisible);
                });

                if (counterEl) {
                    counterEl.textContent = 'Menampilkan ' + visibleCount + ' menu';
                }
                if (emptyState) {
                    emptyState.classList.toggle('d-none', visibleCount > 0);
                }
            }

            roleBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeRole = btn.dataset.roleFilter || 'all';
                    roleBtns.forEach(function (b) {
                        b.classList.toggle('btn-primary', b === btn);
                        b.classList.toggle('btn-outline-secondary', b !== btn);
                    });
                    filterGuide();
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', filterGuide);
            }
            if (searchClear && searchInput) {
                searchClear.addEventListener('click', function () {
                    searchInput.value = '';
                    filterGuide();
                    searchInput.focus();
                });
            }
        });
    </script>
</body>
</html>
